<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Events\RoomTransferred;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Models\Room;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — Transfer a reservation to a different room (rehousing).
 *
 * Typical reasons: a guest complaint, an HVAC issue, a VIP upgrade.
 * The previous room goes back to the inventory pool; the new room
 * must currently be ASSIGNABLE (not occupied, not blocked).
 *
 * Targets a single {@see ReservationLine}; on a group booking only
 * the affected line is moved, the master is left alone.
 */
final class TransferRoomAction extends BaseAction
{
    public function execute(
        Reservation $reservation,
        string $newRoomId,
        string $actorId,
        ?string $reason = null,
    ): Reservation {
        return $this->transaction(function () use ($reservation, $newRoomId, $actorId, $reason): Reservation {
            /** @var ReservationLine|null $line */
            $line = $reservation->lines()->first();
            if ($line === null) {
                throw new \DomainException("Reservation {$reservation->id} has no line to transfer.");
            }

            $previousRoomId = $line->room_id;

            /** @var Room $newRoom */
            $newRoom = Room::findOrFail($newRoomId);

            if (! $newRoom->isAssignable() && $previousRoomId !== $newRoom->id) {
                throw new ReservationUnavailableException(
                    roomCategoryId: (string) ($newRoom->room_category_id ?? 'unknown'),
                    checkInDate: $line->check_in_date->toDateString(),
                    checkOutDate: $line->check_out_date->toDateString(),
                    message: "Room {$newRoom->id} is not assignable for rehousing.",
                );
            }

            $line->update([
                'room_id' => $newRoom->id,
                'status' => 'ASSIGNED',
            ]);

            $fresh = $reservation->fresh('lines');

            $this->emit(new RoomTransferred(
                reservation: $fresh,
                previousRoomId: (string) ($previousRoomId ?? ''),
                newRoomId: $newRoom->id,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }
}
