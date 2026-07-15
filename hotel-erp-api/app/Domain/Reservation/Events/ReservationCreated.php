<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a new reservation is created.
 *
 * Vol.1 §Module 9: triggers availability recomputation, channel
 * confirmation push, and BI enrichment (lead time, source mix).
 */
final class ReservationCreated extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
