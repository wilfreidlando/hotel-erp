<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLotMovement;
use App\Domain\Inventory\Models\StockWarehouse;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Raised when a lot has crossed its `expiry_date` AND still holds
 * quantity. Listeners block sales for the affected lot and notify the
 * operations manager so the operator can quarantine the stock.
 */
final class StockLotExpired
{
    use Dispatchable;

    public function __construct(
        public readonly StockItem $item,
        public readonly StockWarehouse $warehouse,
        public readonly StockLotMovement $lotMovement,
        /** Days since the original expiry date (positive, never zero). */
        public readonly int $daysOverdue,
    ) {}
}