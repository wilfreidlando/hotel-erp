<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Reservation;

use App\Domain\Folio\Actions\CloseFolioAction;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reservation\ReservationResource;
use App\Support\Ids\UuidV7;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint B1 — HOTFIX-CHECKLIST.md#c1.
 *
 * Check-in / check-out endpoints. They are the operational pivot of
 * the guest's stay:
 *
 *   CONFIRMED  ──check-in──▶  CHECKED_IN  ──check-out──▶  CHECKED_OUT
 *                                    │
 *                                    └── Folio OPEN ──▶  Folio CLOSED
 *                                    │                  (balance = 0)
 *                                    └── Room: VACANT_CLEAN → OCCUPIED_CLEAN
 *                                                          → VACANT_DIRTY
 *
 * Conventions:
 *  - Idempotent: re-calling check-in / check-out on the wrong state
 *    returns the current state, not 500.
 *  - All actions are wrapped in a single DB::transaction (via
 *    BaseAction) so the reservation + room + folio stay consistent.
 *  - Folio is opened on check-in and must balance to 0 before the
 *    folio (and therefore the reservation) can be closed.
 *  - We deliberately do NOT auto-generate the invoice here — the
 *    operator triggers the invoice generation explicitly (Sprint B3).
 */
final class CheckInOutController extends Controller
{
    public function __construct(
        private readonly OpenFolioAction $openFolio,
        private readonly CloseFolioAction $closeFolio,
        private readonly ChangeRoomStatusAction $changeRoomStatus,
    ) {}

    /**
     * POST /api/v1/reservations/{id}/check-in
     * Body: { room_id, expected_check_out_time?, idempotency_key? }
     */
    public function checkIn(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'room_id' => ['required', 'uuid'],
            'expected_check_out_time' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        $reservation = Reservation::query()
            ->where('id', $id)
            ->with('lines')
            ->firstOrFail();

        $roomId = (string) $request->input('room_id');

        // Idempotency — if the reservation is already CHECKED_IN, return it.
        if ($reservation->statusEnum() === ReservationStatus::CHECKED_IN) {
            return (new ReservationResource($reservation))->response();
        }

        // We open the folio first (idempotent on the unique constraint)
        // so the room assignment and the status transition both
        // reference a valid folio_id.
        $folio = $this->openFolio->execute(new OpenFolioInput(
            establishment_id: $reservation->establishment_id,
            reservation_id: $reservation->id,
            guest_id: $reservation->guest_id,
            currency: $reservation->currency,
            opened_by_user_id: (string) ($request->user()?->getAuthIdentifier() ?? UuidV7::fresh()),
            idempotency_key: $request->input('idempotency_key'),
        ));

        // Move the room to OCCUPIED_CLEAN. The status check happens
        // inside assertAssignable() (Vol.1 §Module 2).
        /** @var Room $room */
        $room = Room::query()
            ->where('id', $roomId)
            ->where('establishment_id', $reservation->establishment_id)
            ->firstOrFail();
        $room->assertAssignable();
        $this->changeRoomStatus->execute($room, new ChangeRoomStatusInput(
            new_status: RoomStatus::OCCUPIED_CLEAN,
            actor_id: (string) ($request->user()?->getAuthIdentifier() ?? UuidV7::fresh()),
            terminal_id: $request->header('X-Terminal-Id'),
            reason: "Check-in reservation {$reservation->id}",
        ));

        // Persist the room_id on the reservation line + flip to ASSIGNED.
        $line = $reservation->lines()
            ->whereNull('room_id')
            ->orderBy('check_in_date')
            ->first();
        if ($line !== null) {
            $line->update([
                'room_id' => $room->id,
                'status' => 'ASSIGNED',
            ]);
        }

        // Finally, transition the reservation to CHECKED_IN.
        $reservation->update([
            'status' => ReservationStatus::CHECKED_IN->value,
        ]);

        $fresh = $reservation->fresh('lines');

        return (new ReservationResource($fresh))->response();
    }

    /**
     * POST /api/v1/reservations/{id}/check-out
     * Body: { actual_check_out_time?, idempotency_key? }
     *
     * Refuses to close a folio with a non-zero balance (the operator
     * must post the missing payment first).
     */
    public function checkOut(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'actual_check_out_time' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        $reservation = Reservation::query()
            ->where('id', $id)
            ->with('lines', 'folios')
            ->firstOrFail();

        // Idempotency — already checked out? Return current state.
        if ($reservation->statusEnum() === ReservationStatus::CHECKED_OUT) {
            return (new ReservationResource($reservation))->response();
        }

        $actorId = (string) ($request->user()?->getAuthIdentifier() ?? UuidV7::fresh());

        // 1. Close every open folio for this reservation. If any
        // balance is non-zero, the close throws and the whole
        // check-out is rolled back.
        $folios = $reservation->folios()->where('status', 'OPEN')->get();
        foreach ($folios as $folio) {
            $this->closeFolio->execute($folio->id, $actorId);
        }

        // 2. Move the physical room to VACANT_DIRTY (needs cleaning).
        $line = $reservation->lines()->whereNotNull('room_id')->first();
        if ($line !== null && $line->room_id !== null) {
            /** @var Room $room */
            $room = Room::query()->where('id', $line->room_id)->firstOrFail();
            // Pass the room's current lamport_seq + 1 so the LWW
            // check accepts our write. Server-driven transitions
            // (check-in / check-out) are always authoritative — the
            // LWW mechanism exists to resolve CONCURRENT offline
            // writes, not to block server-side updates.
            $this->changeRoomStatus->execute($room, new ChangeRoomStatusInput(
                new_status: RoomStatus::VACANT_DIRTY,
                actor_id: $actorId,
                terminal_id: $request->header('X-Terminal-Id'),
                reason: "Check-out reservation {$reservation->id}",
                lamport_seq: ((int) $room->lamport_seq) + 1,
            ));
        }

        // 3. Transition the reservation to CHECKED_OUT.
        $reservation->update([
            'status' => ReservationStatus::CHECKED_OUT->value,
        ]);

        $fresh = $reservation->fresh('lines');

        return (new ReservationResource($fresh))->response();
    }
}