<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLotMovement;
use App\Domain\Inventory\Models\StockWarehouse;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Raised by the daily expiry scan when a lot is about to expire
 * within the configurable `inventory.expiry_warning_days` window
 * (default J-7, configurable per establishment).
 *
 * ADR-0027 §7 — perishable stock must trigger a manual action
 * BEFORE the lot goes out of date, not after. Listeners (notification,
 * Reverb broadcast, optional auto-discount) fan out from this event.
 */
final class StockLotExpiringSoon
{
    use Dispatchable;

    public function __construct(
        public readonly StockItem $item,
        public readonly StockWarehouse $warehouse,
        public readonly StockLotMovement $lotMovement,
        /** Days remaining until expiry (always > 0 at emission time). */
        public readonly int $daysRemaining,
    ) {}
}