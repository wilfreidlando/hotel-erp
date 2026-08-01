<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Support\DomainEvent;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;

/**
 * Fired when a stock level drops below the configured min_stock.
 * Listener: NotifyLowStockListener + optional AutoCreatePurchaseRequestListener.
 */
final class StockLevelLow extends DomainEvent
{
    public function __construct(
        public readonly StockItem $item,
        public readonly StockWarehouse $warehouse,
        public readonly float $currentQty,
        public readonly float $minStock,
    ) {
        parent::__construct(establishmentId: $item->establishment_id);
    }
}
