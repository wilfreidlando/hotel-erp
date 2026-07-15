<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a reservation's stay dates are extended. Listeners
 * must recompute the pricing (extension may push the stay past a
 * rate-period boundary) and update the channels that need the new
 * checkout date.
 */
final class StayExtended extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $previousCheckOutDate,
        public readonly string $newCheckOutDate,
        public readonly int $additionalNights,
        public readonly string $actorId,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
