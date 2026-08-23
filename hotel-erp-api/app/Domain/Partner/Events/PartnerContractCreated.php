<?php

declare(strict_types=1);

namespace App\Domain\Partner\Events;

use App\Domain\Partner\Models\PartnerContract;
use App\Domain\Support\DomainEvent;

/**
 * M12-2 — un contrat (conditions négociées, commission, validité)
 * vient d'être posé pour un partenaire.
 */
final class PartnerContractCreated extends DomainEvent
{
    public function __construct(
        public readonly PartnerContract $contract,
        public readonly ?string $actorId,
    ) {
        parent::__construct($contract->establishment_id);
    }
}
