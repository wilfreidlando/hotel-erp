<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Events\StockOutOfStock;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

final class NotifyOutOfStockListener implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(StockOutOfStock $event): void
    {
        $this->dispatcher->dispatch(
            template: 'stock_out_of_stock',
            payload: [
                'item_name' => $event->item->name,
                'item_sku' => $event->item->sku,
                'warehouse_name' => $event->warehouse->name,
            ],
            establishmentId: $event->item->establishment_id,
            severity: 'critical',
        );
    }
}
