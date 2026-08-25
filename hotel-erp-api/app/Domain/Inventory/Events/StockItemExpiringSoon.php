<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Raised by the daily expiry scan when an article that is perishable
 * but NOT lot-tracked is about to expire.
 *
 * For these articles (e.g. "Yaourt individuel", "Sandwich du jour"),
 * the expiry date lives on `stock_items.default_expiry_date`. There is
 * no lot to scan — the article as a whole is what expires.
 *
 * Listeners (notifications, FEFO warning, auto-promo suggestion)
 * fan out from this event.
 */
final class StockItemExpiringSoon
{
    use Dispatchable;

    public function __construct(
        public readonly StockItem $item,
        public readonly StockLevel $level,
        /** Days remaining until expiry (always > 0 at emission). */
        public readonly int $daysRemaining,
    ) {}
}