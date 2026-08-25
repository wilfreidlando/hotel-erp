<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Raised when an article that is perishable but NOT lot-tracked has
 * crossed its `default_expiry_date` AND still has positive stock in
 * at least one warehouse. Listeners block the SALE flow for that
 * article and notify the operations manager.
 */
final class StockItemExpired
{
    use Dispatchable;

    public function __construct(
        public readonly StockItem $item,
        public readonly StockLevel $level,
        /** Days since the original expiry date (positive, never zero). */
        public readonly int $daysOverdue,
    ) {}
}