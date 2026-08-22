<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Actions\Inputs\AssignRoomInput;
use App\Domain\Room\Events\RoomAssignedToReservation;
use App\Domain\Room\Exceptions\NoAssignableReservationLineException;
use App\Domain\Room\Exceptions\RoomNotAssignableException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Assigns a room to a reservation.
 *
 * Vol.1 §Module 2 Règle de gestion:
 *   "Une chambre en statut 'Sale' ou 'En maintenance' ne peut pas
 *    être attribuée à une nouvelle réservation."
 *
 * The action delegates the status check to the model's
 * `assertAssignable()` method, which throws a
 * {@see RoomNotAssignableException}
 * when the room is in a non-assignable state.
 *
 * HOTFIX-CHECKLIST.md#c1 (Sprint B1) — beyond the original spec, this
 * action now ALSO:
 *  1. Mutes the room status to `OCCUPIED_CLEAN` (the guest moves in).
 *  2. Writes the `room_id` onto the first reservation line for the
 *     reservation (the operational line that drives housekeeping).
 *
 * Both happen inside the same transaction so the room + the
 * reservation stay consistent. The Lamport clock is bumped once
 * (LWW conflict resolution) and the
 * {@see RoomAssignedToReservation} event is
 * emitted for downstream listeners (housekeeping, BI, Reverb).
 */
final class AssignRoomToReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(AssignRoomInput $input): Room
    {
        return $this->transaction(function () use ($input): Room {
            /** @var Room $room */
            $room = Room::query()
                ->where('id', $input->room_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Enforces Vol.1 §Module 2 — throws if status is not assignable.
            $room->assertAssignable();

            // Chantier 24 — M2-É8 : cherche la ligne libre AVANT toute
            // mutation de la chambre. Sans cette garde, une réservation
            // sans ligne disponible (aucune, ou toutes déjà assignées)
            // laissait la chambre passer en OCCUPIED sans qu'aucun lien
            // ne la rattache à un séjour réel — une chambre "fantôme".
            // We attach to the first line (group-bookings are out of
            // scope of this action — multi-room bookings are covered
            // by Sprint B5+).
            $line = ReservationLine::query()
                ->where('reservation_id', $input->reservation_id)
                ->whereNull('room_id')
                ->orderBy('check_in_date')
                ->first();

            if ($line === null) {
                throw new NoAssignableReservationLineException($room->id, $input->reservation_id);
            }

            // 1. Update the room's Lamport seq + status to OCCUPIED.
            $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');
            $room->update([
                'status' => RoomStatus::OCCUPIED_CLEAN->value,
                'lamport_seq' => $lamportSeq,
            ]);

            // 2. Attach the room to the reservation line so housekeeping
            // and front-desk know which physical unit is committed.
            $line->update([
                'room_id' => $room->id,
                'status' => 'ASSIGNED',
            ]);

            $this->emit(new RoomAssignedToReservation(
                room: $room,
                reservationId: $input->reservation_id,
                actorId: $input->actor_id,
            ));

            return $room->fresh();
        });
    }
}
