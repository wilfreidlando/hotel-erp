<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Support\DomainEvent;

/**
 * Emitted after an inventory count is fully validated. Writes
 * INVENTORY_ADJUSTMENT movements and reconciles stock_levels.
 */
final class InventoryCountValidated extends DomainEvent
{
    public function __construct(
        public readonly StockInventoryCount $count,
        public readonly string $actorUserId,
        public readonly float $totalVarianceCost,
    ) {
        parent::__construct(establishmentId: $count->establishment_id);
    }
}
