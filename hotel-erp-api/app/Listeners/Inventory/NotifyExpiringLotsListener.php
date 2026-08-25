<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Events\StockItemExpired;
use App\Domain\Inventory\Events\StockItemExpiringSoon;
use App\Domain\Inventory\Events\StockLotExpired;
use App\Domain\Inventory\Events\StockLotExpiringSoon;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Notifies the operations manager (and broadcasts on Reverb) when
 * a lot OR a non-lot-tracked perishable article is about to expire
 * or has already expired.
 *
 * The dispatcher routes the four events to the correct method via
 * the `subscribe()` hook:
 *   - StockLotExpiringSoon → handle()         (per-lot warning)
 *   - StockLotExpired     → handleExpired()   (per-lot overdue)
 *   - StockItemExpiringSoon → handleItem()    (per-article warning, no lot)
 *   - StockItemExpired     → handleItemExpired() (per-article overdue)
 */
final class NotifyExpiringLotsListener implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(StockLotExpiringSoon $event): void
    {
        $this->dispatcher->dispatch(
            template: 'stock_lot_expiring_soon',
            payload: [
                'item_name'     => $event->item->name,
                'item_sku'      => $event->item->sku,
                'lot_reference' => $event->lotMovement->lot_reference,
                'warehouse_name' => $event->warehouse->name,
                'quantity'      => (string) $event->lotMovement->quantity,
                'expiry_date'   => $event->lotMovement->expiry_date?->toDateString(),
                'days_remaining' => $event->daysRemaining,
            ],
            establishmentId: $event->item->establishment_id,
            severity: $event->daysRemaining <= 7 ? 'danger' : 'warning',
        );
    }

    public function handleExpired(StockLotExpired $event): void
    {
        $this->dispatcher->dispatch(
            template: 'stock_lot_expired',
            payload: [
                'item_name'     => $event->item->name,
                'item_sku'      => $event->item->sku,
                'lot_reference' => $event->lotMovement->lot_reference,
                'warehouse_name' => $event->warehouse->name,
                'quantity'      => (string) $event->lotMovement->quantity,
                'expiry_date'   => $event->lotMovement->expiry_date?->toDateString(),
                'days_overdue'  => $event->daysOverdue,
            ],
            establishmentId: $event->item->establishment_id,
            severity: 'danger',
        );
    }

    /**
     * Per-article (no lot) variant — for perishable items without lot
     * tracking. The article-level `default_expiry_date` is what we
     * compare against today; the affected `stock_level` is included so
     * the operator knows where the stock sits.
     */
    public function handleItem(StockItemExpiringSoon $event): void
    {
        $this->dispatcher->dispatch(
            template: 'stock_item_expiring_soon',
            payload: [
                'item_name' => $event->item->name,
                'item_sku' => $event->item->sku,
                'warehouse_name' => $event->level->warehouse_id,
                'quantity_on_hand' => (string) $event->level->quantity_on_hand,
                'default_expiry_date' => $event->item->default_expiry_date?->toDateString(),
                'days_remaining' => $event->daysRemaining,
            ],
            establishmentId: $event->item->establishment_id,
            severity: $event->daysRemaining <= 7 ? 'danger' : 'warning',
        );
    }

    public function handleItemExpired(StockItemExpired $event): void
    {
        $this->dispatcher->dispatch(
            template: 'stock_item_expired',
            payload: [
                'item_name' => $event->item->name,
                'item_sku' => $event->item->sku,
                'warehouse_name' => $event->level->warehouse_id,
                'quantity_on_hand' => (string) $event->level->quantity_on_hand,
                'default_expiry_date' => $event->item->default_expiry_date?->toDateString(),
                'days_overdue' => $event->daysOverdue,
            ],
            establishmentId: $event->item->establishment_id,
            severity: 'danger',
        );
    }

    /**
     * The dispatcher subscribes both events to this listener —
     * handleExpired is invoked via a dedicated method since
     * `handle()` can only carry one event signature.
     */
    public function subscribe($events): array
    {
        return [
            \App\Domain\Inventory\Events\StockLotExpiringSoon::class => 'handle',
            \App\Domain\Inventory\Events\StockLotExpired::class => 'handleExpired',
            \App\Domain\Inventory\Events\StockItemExpiringSoon::class => 'handleItem',
            \App\Domain\Inventory\Events\StockItemExpired::class => 'handleItemExpired',
        ];
    }
}