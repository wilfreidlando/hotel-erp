<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a reservation transitions to CONFIRMED (either by
 * the hotel directly or by an external channel callback).
 */
final class ReservationConfirmed extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
