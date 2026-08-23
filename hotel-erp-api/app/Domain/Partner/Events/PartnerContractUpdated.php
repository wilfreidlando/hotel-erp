<?php

declare(strict_types=1);

namespace App\Domain\Partner\Events;

use App\Domain\Partner\Models\PartnerContract;
use App\Domain\Support\DomainEvent;

final class PartnerContractUpdated extends DomainEvent
{
    public function __construct(
        public readonly PartnerContract $contract,
        public readonly ?string $actorId,
    ) {
        parent::__construct($contract->establishment_id);
    }
}
