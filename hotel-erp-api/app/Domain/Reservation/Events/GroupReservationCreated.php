<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * ADR-0063 — émis quand une réservation de groupe (une mère, N filles)
 * est créée. Distinct de {@see ReservationCreated}, émis pour chaque
 * chambre individuellement par `CreateReservationAction` — ce second
 * événement porte le fait "groupe", pour un listener qui voudrait
 * réagir au groupe dans son ensemble sans s'abonner à chaque chambre.
 */
final class GroupReservationCreated extends DomainEvent
{
    public function __construct(
        public readonly Reservation $masterReservation,
        public readonly int $roomCount,
        public readonly string $actorId,
    ) {
        parent::__construct($masterReservation->establishment_id);
    }
}
