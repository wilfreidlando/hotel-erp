<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Sync;

use App\Domain\Reservation\Actions\Inputs\SyncReservationInput;
use App\Domain\Reservation\Actions\UpsertReservationAction;
use App\Domain\Reservation\Exceptions\ReservationConflictException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reservation\ReservationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * PowerSync offline sync endpoint for reservations.
 *
 * Idempotent upsert (per-row UUID + lamport_seq). Stale rows are
 * skipped silently (LWW); a {@see ReservationConflictException} on
 * the server side is converted into a per-row entry in the response
 * so the client knows which writes were rejected.
 *
 * POST /api/v1/sync/reservations
 * Body: { reservations: [...], terminal_id: "..." }
 */
final class SyncReservationsController extends Controller
{
    public function __construct(
        private readonly UpsertReservationAction $upsertAction,
    ) {}

    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reservations' => ['required', 'array', 'min:1', 'max:500'],
            'reservations.*.id' => ['nullable', 'uuid'],
            'reservations.*.reference' => ['required', 'string', 'max:40'],
            'reservations.*.source' => ['nullable', 'string', 'in:DIRECT,OTA,BOOKING_ENGINE,AGENT,GROUP'],
            'reservations.*.channel' => ['nullable', 'string', 'max:64'],
            'reservations.*.guest_id' => ['nullable', 'uuid'],
            'reservations.*.guest_full_name' => ['required', 'string', 'max:200'],
            'reservations.*.guest_email' => ['nullable', 'email'],
            'reservations.*.guest_phone' => ['nullable', 'string', 'max:40'],
            'reservations.*.guest_locale' => ['nullable', 'string', 'max:8'],
            'reservations.*.guest_country_code' => ['nullable', 'string', 'size:2'],
            'reservations.*.check_in_date' => ['required', 'date'],
            'reservations.*.check_out_date' => ['required', 'date', 'after:check_in_date'],
            'reservations.*.adults' => ['nullable', 'integer'],
            'reservations.*.children' => ['nullable', 'integer'],
            'reservations.*.infants' => ['nullable', 'integer'],
            'reservations.*.room_category_id' => ['nullable', 'uuid'],
            'reservations.*.rate_plan_id' => ['nullable', 'uuid'],
            'reservations.*.currency' => ['nullable', 'string', 'size:3'],
            'reservations.*.status' => ['nullable', 'string', 'in:DRAFT,PENDING,CONFIRMED,GUARANTEED,CHECKED_IN,CHECKED_OUT,CANCELLED,NO_SHOW'],
            'reservations.*.special_requests' => ['nullable', 'string'],
            'reservations.*.metadata' => ['nullable', 'array'],
            'reservations.*.created_offline' => ['nullable', 'boolean'],
            'reservations.*.terminal_id' => ['nullable', 'string', 'max:64'],
            'reservations.*.synced_at' => ['nullable', 'date'],
            'reservations.*.lamport_seq' => ['nullable', 'integer'],
            'reservations.*.idempotency_key' => ['nullable', 'uuid'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
        ]);

        $terminalId = $validated['terminal_id'] ?? null;
        $synced = [];
        $conflicts = [];

        DB::transaction(function () use ($validated, $terminalId, &$synced, &$conflicts): void {
            foreach ($validated['reservations'] as $row) {
                $input = SyncReservationInput::fromPayload($row, $terminalId);
                try {
                    $synced[] = $this->upsertAction->execute($input);
                } catch (ReservationConflictException $e) {
                    $conflicts[] = [
                        'id' => $row['id'] ?? null,
                        'incoming_lamport_seq' => $e->incomingLamportSeq,
                        'server_lamport_seq' => $e->reservation->lamport_seq,
                    ];
                }
            }
        });

        return response()->json([
            'data' => [
                'synced' => count($synced),
                'conflicts' => count($conflicts),
                'reservations' => ReservationResource::collection(collect($synced)),
                'conflict_details' => $conflicts,
            ],
        ]);
    }
}
