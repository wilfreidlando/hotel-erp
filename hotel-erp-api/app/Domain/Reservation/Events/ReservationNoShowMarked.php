<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a reservation is marked as no-show.
 *
 * Per Vol.1 §Module 9 and the NoShowPolicy, the system posts a
 * one-night penalty on the folio (Module 14 — pending). For now the
 * event carries enough context for the future folio listener to do
 * the post without re-querying the reservation.
 */
final class ReservationNoShowMarked extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
