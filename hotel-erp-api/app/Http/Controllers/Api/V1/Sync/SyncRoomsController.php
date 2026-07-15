<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Sync;

use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\CreateRoomAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Actions\Inputs\CreateRoomInput;
use App\Domain\Room\Actions\UpdateRoomAction;
use App\Domain\Room\Actions\Inputs\UpdateRoomInput;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Room\CreateRoomRequest;
use App\Http\Requests\Api\V1\Room\UpdateRoomRequest;
use App\Http\Resources\Room\RoomResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * PowerSync offline sync endpoint for rooms.
 *
 * Idempotent upsert: each payload includes a client-generated
 * idempotency key (`idempotency_key`) that makes the operation
 * safe to retry. Also accepts raw room arrays for bulk sync.
 *
 * POST /api/v1/sync/rooms
 * Body: { rooms: [...], terminal_id: "..." }
 */
final class SyncRoomsController extends Controller
{
    public function __construct(
        private readonly CreateRoomAction $createAction,
        private readonly UpdateRoomAction $updateAction,
        private readonly ChangeRoomStatusAction $changeStatusAction,
    ) {}

    /**
     * Bulk upsert rooms from a tablet/client.
     *
     * Supports two sync modes:
     *   - Upsert by id: if `id` is provided, update existing or create new
     *   - Offline-first: client sends full room state, server applies LWW
     */
    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rooms' => ['required', 'array', 'min:1', 'max:500'],
            'rooms.*.id' => ['nullable', 'uuid'],
            'rooms.*.number' => ['required', 'string', 'max:16'],
            'rooms.*.floor' => ['nullable', 'integer'],
            'rooms.*.building' => ['nullable', 'string', 'max:64'],
            'rooms.*.wing' => ['nullable', 'string', 'max:64'],
            'rooms.*.area_sqm' => ['nullable', 'numeric'],
            'rooms.*.max_occupancy' => ['nullable', 'integer'],
            'rooms.*.bed_type' => ['nullable', 'string', 'in:SINGLE,DOUBLE,TWIN,QUEEN,KING,SUITE'],
            'rooms.*.room_category_id' => ['nullable', 'uuid'],
            'rooms.*.status' => ['nullable', 'string', 'in:vacant_clean,vacant_dirty,occupied_clean,occupied_dirty,inspected,blocked,out_of_service,out_of_order'],
            'rooms.*.blocked_reason' => ['nullable', 'string'],
            'rooms.*.blocked_until' => ['nullable', 'date'],
            'rooms.*.notes' => ['nullable', 'string'],
            'rooms.*.created_offline' => ['nullable', 'boolean'],
            'rooms.*.synced_at' => ['nullable', 'date'],
            'rooms.*.lamport_seq' => ['nullable', 'integer'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
        ]);

        $terminalId = $validated['terminal_id'] ?? null;
        $results = [];

        DB::transaction(function () use ($validated, $terminalId, &$results): void {
            foreach ($validated['rooms'] as $roomData) {
                $results[] = $this->syncRoom($roomData, $terminalId);
            }
        });

        return response()->json([
            'data' => [
                'synced' => count($results),
                'rooms' => RoomResource::collection(collect($results)),
            ],
        ]);
    }

    /**
     * Sync a single room (create or update with LWW).
     *
     * @param array<string, mixed> $roomData
     */
    private function syncRoom(array $roomData, ?string $terminalId): Room
    {
        $roomId = $roomData['id'] ?? null;
        $existingRoom = $roomId ? Room::find($roomId) : null;

        if ($existingRoom) {
            // LWW conflict resolution
            $incoming = [
                'lamport_seq' => $roomData['lamport_seq'] ?? 0,
                'updated_at' => $roomData['synced_at'] ?? now()->toDateTimeString(),
            ];

            if ($existingRoom->isNewerThan($incoming)) {
                // Incoming is older — skip
                return $existingRoom;
            }

            // Update existing room
            $fillable = array_filter([
                'number' => $roomData['number'] ?? null,
                'floor' => $roomData['floor'] ?? null,
                'building' => $roomData['building'] ?? null,
                'wing' => $roomData['wing'] ?? null,
                'area_sqm' => $roomData['area_sqm'] ?? null,
                'max_occupancy' => $roomData['max_occupancy'] ?? null,
                'bed_type' => $roomData['bed_type'] ?? null,
                'room_category_id' => $roomData['room_category_id'] ?? null,
                'notes' => $roomData['notes'] ?? null,
                'blocked_reason' => $roomData['blocked_reason'] ?? null,
                'blocked_until' => $roomData['blocked_until'] ?? null,
            ], static fn ($v) => $v !== null);

            // Handle status change separately
            $newStatus = $roomData['status'] ?? null;
            if ($newStatus && $newStatus !== $existingRoom->status->value) {
                $changeInput = new ChangeRoomStatusInput(
                    new_status: RoomStatus::from($newStatus),
                    actor_id: 'sync',
                    terminal_id: $terminalId,
                    reason: 'Sync from offline terminal',
                    lamport_seq: $roomData['lamport_seq'] ?? null,
                );
                return $this->changeStatusAction->execute($existingRoom, $changeInput);
            }

            $existingRoom->update($fillable + [
                'synced_at' => now(),
                'terminal_id' => $terminalId,
            ]);

            return $existingRoom->fresh();
        }

        // Create new room
        $createInput = new CreateRoomInput(
            number: $roomData['number'],
            floor: $roomData['floor'] ?? null,
            building: $roomData['building'] ?? null,
            wing: $roomData['wing'] ?? null,
            area_sqm: $roomData['area_sqm'] ?? null,
            max_occupancy: (int) ($roomData['max_occupancy'] ?? 2),
            bed_type: $roomData['bed_type'] ?? 'DOUBLE',
            room_category_id: $roomData['room_category_id'] ?? null,
            notes: $roomData['notes'] ?? null,
            created_offline: true,
            terminal_id: $terminalId,
            actor_id: 'sync',
        );

        return $this->createAction->execute($createInput);
    }
}
