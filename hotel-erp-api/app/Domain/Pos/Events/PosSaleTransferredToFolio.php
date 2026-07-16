<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\DomainEvent;

final readonly class PosSaleTransferredToFolio implements DomainEvent
{
    public function __construct(
        public PosSale $sale,
        public string $folioId,
        public string $actorId,
    ) {}
}
