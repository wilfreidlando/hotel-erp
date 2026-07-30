<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Events\StockLevelLow;
use App\Domain\Inventory\Models\StockItem;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Fires a low-stock notification to the purchasing manager.
 * ADR-0027 + ADR-0029.
 */
final class NotifyLowStockListener implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(StockLevelLow $event): void
    {
        $this->dispatcher->dispatch(
            template: 'stock_level_low',
            payload: [
                'item_name' => $event->item->name,
                'item_sku' => $event->item->sku,
                'warehouse_name' => $event->warehouse->name,
                'current_qty' => $event->currentQty,
                'min_stock' => $event->minStock,
            ],
            establishmentId: $event->item->establishment_id,
            severity: 'warning',
        );
    }
}
