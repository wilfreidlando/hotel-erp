<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;

/**
 * Chantier 16 — Outillage M1 (M1-15 : réouverture automatique).
 *
 * Émis par `ReactivateEstablishmentAction`, soit en réponse à une
 * action manuelle, soit par le scheduler
 * `establishments:reactivate-paused` (actorId `system:scheduler`).
 *
 * Côté notifications, cet événement permet d'informer le groupe de la
 * réouverture. Côté UI, il déclenche un toast sur l'écran de l'opérateur
 * qui observait l'établissement en pause.
 */
final class EstablishmentReactivated extends DomainEvent
{
    public function __construct(
        public readonly Establishment $establishment,
        public readonly string $previousStatus,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
