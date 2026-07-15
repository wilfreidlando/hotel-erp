<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\AssignRoomInput;
use App\Domain\Room\Events\RoomAssignedToReservation;
use App\Domain\Room\Models\Room;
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
 * {@see \App\Domain\Room\Exceptions\RoomNotAssignableException}
 * when the room is in a non-assignable state.
 *
 * The actual room-status change (VACANT_CLEAN → OCCUPIED or
 * RESERVED) is the responsibility of the Reservation module.
 * This action only validates + emits the event for the
 * downstream workflow to act on.
 */
final class AssignRoomToReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(AssignRoomInput $input): Room
    {
        $room = Room::findOrFail($input->room_id);

        // Enforces Vol.1 §Module 2 — throws if status is not assignable.
        $room->assertAssignable();

        $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');
        $room->lamport_seq = $lamportSeq;
        $room->save();

        $this->emit(new RoomAssignedToReservation(
            room: $room,
            reservationId: $input->reservation_id,
            actorId: $input->actor_id,
        ));

        return $room;
    }
}
