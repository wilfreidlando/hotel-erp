<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Module 9 — M9-13.
 *
 * Emitted when a check-in proceeds WITHOUT a valid guarantee, on the
 * strength of a traced managerial derogation (chef de réception ou
 * directeur — cf. `docs/01-metier/modules/M09-reservations.md
 * §Rôles et permissions`). The role check itself happens upstream
 * in `CheckInRequest::authorize()`; this event is the durable trace
 * that M9-13 requires ("sauf dérogation managériale tracée").
 */
final class GuaranteeWaived extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
        public readonly string $reason,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
