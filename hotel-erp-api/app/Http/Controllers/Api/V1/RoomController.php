<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Room\Actions\AssignRoomToReservationAction;
use App\Domain\Room\Actions\BlockRoomAction;
use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\CreateRoomAction;
use App\Domain\Room\Actions\GetRoomHistoryAction;
use App\Domain\Room\Actions\GetRoomListAction;
use App\Domain\Room\Actions\GetRoomRackAction;
use App\Domain\Room\Actions\Inputs\AssignRoomInput;
use App\Domain\Room\Actions\Inputs\BlockRoomInput;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Actions\Inputs\CreateRoomInput;
use App\Domain\Room\Actions\Inputs\MarkHousekeepingDoneInput;
use App\Domain\Room\Actions\Inputs\UpdateRoomInput;
use App\Domain\Room\Actions\MarkHousekeepingDoneAction;
use App\Domain\Room\Actions\UnblockRoomAction;
use App\Domain\Room\Actions\UpdateRoomAction;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Room\AssignRoomRequest;
use App\Http\Requests\Api\V1\Room\BlockRoomRequest;
use App\Http\Requests\Api\V1\Room\ChangeRoomStatusRequest;
use App\Http\Requests\Api\V1\Room\CreateRoomRequest;
use App\Http\Requests\Api\V1\Room\MarkHousekeepingDoneRequest;
use App\Http\Requests\Api\V1\Room\UpdateRoomRequest;
use App\Http\Resources\Room\RoomResource;
use App\Http\Resources\Room\RoomRackResource;
use App\Http\Resources\Room\RoomRackResourceCollection;
use App\Http\Resources\Room\RoomStatusHistoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Room management — CRUD + status actions + rack + list.
 * All business logic delegated to Actions.
 */
final class RoomController extends Controller
{
    public function __construct(
        private readonly GetRoomListAction $listAction,
        private readonly GetRoomRackAction $rackAction,
    ) {}

    // ─── CRUD ─────────────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'building' => $request->query('building'),
            'floor' => $request->query('floor'),
            'wing' => $request->query('wing'),
            'status' => $request->query('status'),
            'bed_type' => $request->query('bed_type'),
            'room_category_id' => $request->query('room_category_id'),
            'available' => $request->query('available'),
        ];

        $perPage = (int) $request->query('per_page', 20);
        $paginator = $this->listAction->execute($filters, $perPage);

        return RoomResource::collection($paginator)->response();
    }

    public function show(string $id): JsonResponse
    {
        $room = Room::with(['category' => fn ($q) => $q->withCount('equipment'), 'statusHistory'])->findOrFail($id);

        return (new RoomResource($room))->response();
    }

    public function store(CreateRoomRequest $request, CreateRoomAction $action): JsonResponse
    {
        $input = CreateRoomInput::fromRequest($request);
        $room = $action->execute($input);

        return (new RoomResource($room->load(['category' => fn ($q) => $q->withCount('equipment')])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateRoomRequest $request, string $id, UpdateRoomAction $action): JsonResponse
    {
        $room = Room::findOrFail($id);
        $input = UpdateRoomInput::fromRequest($request);
        $updated = $action->execute($room, $input);

        return (new RoomResource($updated->load(['category' => fn ($q) => $q->withCount('equipment')])))->response();
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $room = Room::findOrFail($id);
        $room->delete();

        return response()->json(null, 204);
    }

    // ─── Status ───────────────────────────────────────────────────────────────

    public function changeStatus(
        ChangeRoomStatusRequest $request,
        string $id,
        ChangeRoomStatusAction $action,
    ): JsonResponse {
        $room = Room::findOrFail($id);
        $input = ChangeRoomStatusInput::fromRequest($request);
        $updated = $action->execute($room, $input);

        return (new RoomResource($updated))->response();
    }

    public function block(BlockRoomRequest $request, string $id, BlockRoomAction $action): JsonResponse
    {
        $room = Room::findOrFail($id);
        $input = BlockRoomInput::fromRequest($request);
        $updated = $action->execute($room, $input);

        return (new RoomResource($updated))->response();
    }

    public function unblock(\App\Http\Requests\Api\V1\Room\UnblockRoomRequest $request, string $id, UnblockRoomAction $action): JsonResponse
    {
        $room = Room::findOrFail($id);
        $input = \App\Domain\Room\Actions\Inputs\UnblockRoomInput::fromRequest($request);
        $updated = $action->execute($room, $input);

        return (new RoomResource($updated))->response();
    }

    // ─── Rack ─────────────────────────────────────────────────────────────────

    public function rack(Request $request): JsonResponse
    {
        $building = $request->query('building');
        $status = $request->query('status');

        $rooms = $this->rackAction->execute($building, $status);
        $summary = $this->rackAction->summary($building);

        return response()->json([
            'data' => RoomRackResource::collection($rooms),
            'meta' => [
                'summary' => $summary,
            ],
        ]);
    }

    /**
     * Vol.1 §Module 2 — Cleaning board (état du jour).
     * Returns VACANT_DIRTY + BLOCKED_CLEANING rooms, ordered for the
     * housekeeping route.
     */
    public function cleaningBoard(Request $request): JsonResponse
    {
        $building = $request->query('building');
        $rooms = $this->rackAction->cleaningBoard($building);
        return RoomResource::collection($rooms)->response();
    }

    /**
     * Vol.1 §Module 2 — Floor-plan cartography.
     * Returns rooms with `floor_plan` JSONB coordinates, ordered for
     * map rendering.
     */
    public function cartography(Request $request): JsonResponse
    {
        $building = $request->query('building');
        $rooms = $this->rackAction->cartography($building);
        return RoomResource::collection($rooms)->response();
    }

    // ─── History ──────────────────────────────────────────────────────────────

    public function history(Request $request, string $id, GetRoomHistoryAction $action): JsonResponse
    {
        $room = Room::findOrFail($id);
        $limit = (int) $request->query('limit', 50);
        $history = $action->execute($room, $limit);

        return RoomStatusHistoryResource::collection($history)->response();
    }

    // ─── Assignment (Vol.1 §Module 2 rule) ──────────────────────────────────

    /**
     * POST /api/v1/rooms/{id}/assign
     * Assigns the room to a reservation. Throws 422 if the room
     * is in a non-assignable status (Sale, Maintenance, …).
     */
    public function assign(AssignRoomRequest $request, string $id, AssignRoomToReservationAction $action): JsonResponse
    {
        // Force the room id from the URL to avoid IDOR.
        $request->merge(['room_id' => $id]);
        $input = AssignRoomInput::fromRequest($request);
        $room = $action->execute($input);

        return (new RoomResource($room))->response();
    }

    // ─── Housekeeping (Vol.1 §Module 15) ───────────────────────────────────

    /**
     * POST /api/v1/rooms/{id}/housekeeping/done
     * Mark the room as cleaned by the housekeeping team.
     * The room must currently be VACANT_DIRTY or BLOCKED_CLEANING.
     */
    public function markHousekeepingDone(
        MarkHousekeepingDoneRequest $request,
        string $id,
        MarkHousekeepingDoneAction $action,
    ): JsonResponse {
        $request->merge(['room_id' => $id]);
        $input = MarkHousekeepingDoneInput::fromRequest($request);
        $room = $action->execute($input);

        return (new RoomResource($room))->response();
    }
}
