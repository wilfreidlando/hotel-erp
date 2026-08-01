<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\DomainEvent;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T1:
 *   Was `implements DomainEvent` (DomainEvent is abstract).
 */
final class PosSaleTransferredToFolio extends DomainEvent
{
    public function __construct(
        public readonly PosSale $sale,
        public readonly string $folioId,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $sale->establishment_id);
    }
}