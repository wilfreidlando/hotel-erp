<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Module 9 — M9-27.
 *
 * Emitted when a reservation is created for a blacklisted guest on
 * the strength of a traced managerial derogation (chef de réception
 * ou directeur — cf. `docs/01-metier/modules/M09-reservations.md
 * §Rôles et permissions`). The role check itself happens upstream in
 * `CreateReservationRequest::authorize()`; this event is the durable
 * trace that M9-27 requires ("validation managériale explicite,
 * tracée").
 */
final class GuestBlacklistWaived extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
        public readonly string $reason,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
