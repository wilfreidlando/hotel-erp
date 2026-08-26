<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Events\StockLevelLow;
use App\Domain\Inventory\Events\StockOutOfStock;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Services\StockConsumptionService;
use App\Domain\Services\Events\RoomServiceOrderSettled;
use App\Domain\Services\Models\ServiceOrder;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Support\Facades\Event;

/**
 * Decrements stock for each line of a settled Room Service order
 * (F8 — closes the missing wiring in ADR-0029 §1).
 *
 * Mirrored on `RoomServiceOrderSettled` (settle-time, ADR-0029 §1),
 * NOT on `RoomServiceOrderCreated` — the line is consumed only after
 * money has moved, idempotently with the cash settle.
 *
 * Routing per line by station:
 *   - line.item has a `station` (BAR / KITCHEN / PASTRY / BARISTA / …)
 *   - `StockConsumptionService::resolveTargetWarehouse(establishmentId, station)`
 *     maps the station to a `WarehouseKind` and returns the matching
 *     warehouse.
 *
 * Idempotency (ADR-0029 §4): the `stock_operation_id` is
 * `room_service:{orderId}:line:{lineId}`. A replay of the same event
 * upserts on this id and never double-decrements.
 *
 * Behaviour for lines without `stock_item_id`:
 *   - skip silently. The line is informational (e.g. a toiletry
 *     refill), not a stock movement.
 *
 * Behaviour on insufficient stock:
 *   - `InsufficientStockException` rolls back the whole settle
 *     unless `stock.allow_negative` for the establishment is true
 *     (ADR-0029 §5 + ADR-0061). The Room Service source uses
 *     `ROOM_SERVICE_CONSUMPTION`, which defaults to `false` per
 *     ADR-0061 — operators opt in via `establishment_inventory_settings`.
 */
final class DecrementStockFromRoomServiceListener
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
        private readonly StockConsumptionService $resolver,
    ) {}

    public function handle(RoomServiceOrderSettled $event): void
    {
        /** @var ServiceOrder $order */
        $order = $event->order;

        foreach ($order->lines()->get() as $line) {
            if ($line->stock_item_id === null) {
                continue;
            }

            /** @var StockItem|null $stockItem */
            $stockItem = StockItem::find($line->stock_item_id);
            if ($stockItem === null) {
                continue;
            }

            try {
                $warehouse = $this->resolver->resolveTargetWarehouse(
                    establishmentId: $order->establishment_id,
                    station: $line->item?->station ?? null,
                    stockItem: $stockItem,
                );
            } catch (\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException) {
                // No warehouse configured for this line's station —
                // skip silently. The listener never breaks the source
                // settle; the line stays informational and the
                // operator is alerted by the Inventory dashboard.
                continue;
            }

            $this->recordMovement->execute(new RecordStockMovementInput(
                establishment_id: $order->establishment_id,
                stock_item_id: $stockItem->id,
                warehouse_id: $warehouse->id,
                type: \App\Domain\Inventory\Enums\StockMovementType::ROOM_SERVICE_CONSUMPTION,
                quantity: (string) $line->quantity,
                unit_cost: (string) $stockItem->cost_price,
                occurred_at: now(),
                source_type: 'room_service',
                source_id: (string) $line->id,
                stock_operation_id: sprintf('room_service:%s:line:%s', $order->id, $line->id),
                actor_user_id: (string) $order->created_by_user_id,
                reason: sprintf('Room service %s', $order->reference),
            ));

            // Threshold / out-of-stock events — same fan-out as POS.
            $recomputed = $stockItem->fresh();
            if ($recomputed !== null && (float) $recomputed->quantity_on_hand <= (float) $recomputed->reorder_threshold) {
                Event::dispatch(new StockLevelLow(
                    stockItem: $recomputed,
                    establishmentId: $order->establishment_id,
                ));
            }
            if ($recomputed !== null && (float) $recomputed->quantity_on_hand < 0) {
                Event::dispatch(new StockOutOfStock(
                    stockItem: $recomputed,
                    establishmentId: $order->establishment_id,
                ));
            }
        }
    }
}
