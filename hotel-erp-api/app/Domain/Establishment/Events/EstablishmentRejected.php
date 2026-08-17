<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Support\DomainEvent;

/**
 * SA-É2 (SA-11) — le Super administrateur a refusé un établissement
 * en attente, motif obligatoire. « Un refus silencieux est un
 * défaut » (processus P2) : ce n'est pas optionnel, tout listener de
 * cet événement doit notifier le groupe.
 *
 * Champs scalaires plutôt que le modèle `Establishment` complet —
 * voir le commentaire équivalent sur {@see EstablishmentValidated}.
 */
final class EstablishmentRejected extends DomainEvent
{
    public function __construct(
        string $establishmentId,
        public readonly string $establishmentName,
        public readonly string $groupId,
        public readonly string $reason,
        public readonly string $rejectedByUserId,
    ) {
        parent::__construct($establishmentId);
    }
}
