<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\DomainEvent;

final readonly class PosSaleCancelled implements DomainEvent
{
    public function __construct(
        public PosSale $sale,
        public string $reason,
        public string $actorId,
    ) {}
}
