<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use RuntimeException;

/**
 * Thrown when a guest cannot be assigned to a room because the
 * room is in an incompatible status.
 *
 * Vol.1 §Module 2 Règle de gestion:
 *   "Une chambre en statut 'Sale' ou 'En maintenance' ne peut pas
 *    être attribuée à une nouvelle réservation."
 */
final class RoomNotAssignableException extends RuntimeException
{
    public function __construct(
        public readonly Room $room,
        public readonly RoomStatus $currentStatus,
    ) {
        parent::__construct(sprintf(
            "Room %s cannot be assigned to a new reservation: current status is '%s'.",
            $room->number,
            $currentStatus->value,
        ));
    }
}
