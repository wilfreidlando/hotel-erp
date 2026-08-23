<?php

declare(strict_types=1);

namespace App\Domain\Partner\Events;

use App\Domain\Partner\Models\Partner;
use App\Domain\Support\DomainEvent;

/**
 * M12 — un partenaire B2B (agence, tour-opérateur, entreprise) vient
 * d'être créé pour l'établissement courant.
 */
final class PartnerCreated extends DomainEvent
{
    public function __construct(
        public readonly Partner $partner,
        public readonly ?string $actorId,
    ) {
        parent::__construct($partner->establishment_id);
    }
}
