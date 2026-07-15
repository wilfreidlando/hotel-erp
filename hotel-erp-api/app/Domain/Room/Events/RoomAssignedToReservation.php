<?php

declare(strict_types=1);

namespace App\Domain\Room\Events;

use App\Domain\Room\Models\Room;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a room is assigned to a reservation (or to a
 * walk-in guest).
 *
 * Vol.1 §Module 2 Règle de gestion: the action refuses to
 * assign a room in a non-assignable status (Sale, Maintenance,
 * OutOfOrder, …). Listeners (typical):
 *   - Update the room status to OCCUPIED (or to RESERVED if
 *     the arrival is later).
 *   - Notify the housekeeping / reception team.
 *   - Audit log entry.
 */
final class RoomAssignedToReservation extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly string $reservationId,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
