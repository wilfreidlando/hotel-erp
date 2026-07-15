<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a reservation line is moved from one physical room to
 * another (rehousing). Listeners update the room rack, housekeeping
 * schedule and the guest's welcome message (door card name).
 */
final class RoomTransferred extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $previousRoomId,
        public readonly string $newRoomId,
        public readonly string $actorId,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
