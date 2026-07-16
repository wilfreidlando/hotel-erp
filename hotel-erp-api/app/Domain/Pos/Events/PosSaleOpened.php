<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a new POS sale was opened.
 * Consumed by the audit trail + the real-time KDS fan-out.
 */
final readonly class PosSaleOpened implements DomainEvent
{
    public function __construct(
        public PosSale $sale,
        public string $actorId,
    ) {}
}
