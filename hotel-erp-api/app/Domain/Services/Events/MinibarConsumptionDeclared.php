<?php

declare(strict_types=1);

namespace App\Domain\Services\Events;

use App\Domain\Services\Models\MinibarConsumption;
use App\Domain\Support\DomainEvent;

final readonly class MinibarConsumptionDeclared implements DomainEvent
{
    public function __construct(
        public MinibarConsumption $consumption,
        public string $actorId,
    ) {}
}
