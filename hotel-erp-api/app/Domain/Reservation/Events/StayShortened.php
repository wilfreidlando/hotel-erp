<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a reservation's stay is shortened (early departure
 * decided ahead of check-out — "suspension" in M6's policy naming).
 * Listeners must recompute pricing and free the released nights back
 * to availability.
 */
final class StayShortened extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $previousCheckOutDate,
        public readonly string $newCheckOutDate,
        public readonly int $fewerNights,
        public readonly string $actorId,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
