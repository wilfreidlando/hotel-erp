<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a new POS sale was opened.
 * Consumed by the audit trail + the real-time KDS fan-out.
 */
final class PosSaleOpened extends DomainEvent
{
    public function __construct(
        public readonly PosSale $sale,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $sale->establishment_id);
    }
}