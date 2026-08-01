<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Support\DomainEvent;

/**
 * Fired when a stock item reaches zero on hand (negative not allowed).
 */
final class StockOutOfStock extends DomainEvent
{
    public function __construct(
        public readonly StockItem $item,
        public readonly StockWarehouse $warehouse,
    ) {
        parent::__construct(establishmentId: $item->establishment_id);
    }
}
