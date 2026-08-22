<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Pos\Events\PosSaleSettled;
use App\Domain\Inventory\Services\StockConsumptionService;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use Illuminate\Support\Facades\Log;

/**
 * ADR-0029 §1 — Decrement stock on POS sale settle.
 *
 * For each sold line with a stock_item_id, computes the target
 * warehouse (BAR ↔ KITCHEN rule) and writes a SALE_CONSUMPTION
 * movement.
 *
 * If the stock item is not configured (no stock_item_id), the line
 * is silently skipped (cash sale of non-tracked item).
 *
 * Chantier 9 — NOT queued, deliberately. ADR-0029 §7: this listener
 * must run inline with the POS settle transaction ("aucune perte
 * d'événement acceptable", "la décrémentation doit être synchronisée
 * avec la transaction POS"). It used to `implement ShouldQueue`, which
 * on this deployment (`QUEUE_CONNECTION=redis`) made the decrement
 * genuinely asynchronous — an `InsufficientStockException` thrown here
 * could no longer roll back the sale it belongs to, and a lost/delayed
 * job left the sale settled with stock silently never decremented.
 */
final class DecrementStockFromPosSaleListener
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
        private readonly StockConsumptionService $resolver,
    ) {}

    public function handle(PosSaleSettled $event): void
    {
        $sale = PosSale::with('lines.item')->find($event->sale->id);
        if ($sale === null) {
            return;
        }

        $actorId = $event->actorId;
        $baseOpId = 'pos-sale-' . $sale->id;

        foreach ($sale->lines as $line) {
            $item = $line->item;
            if ($item === null || $item->stock_item_id === null) {
                continue;
            }
            $stockItem = \App\Domain\Inventory\Models\StockItem::find($item->stock_item_id);
            if ($stockItem === null) {
                continue;
            }

            try {
                $warehouse = $this->resolver->resolveTargetWarehouse(
                    establishmentId: $sale->establishment_id,
                    station: $line->station,
                    stockItem: $stockItem,
                );
            } catch (\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException $e) {
                Log::warning('Stock warehouse not configured for POS line', [
                    'sale_id' => $sale->id,
                    'line_id' => $line->id,
                    'stock_item_id' => $stockItem->id,
                    'station' => $line->station,
                ]);
                continue;
            }

            $qty = (float) $line->quantity;
            $unitCost = (float) $stockItem->cost_price;

            $this->recordMovement->execute(new RecordStockMovementInput(
                establishment_id: $sale->establishment_id,
                stock_item_id: $stockItem->id,
                warehouse_id: $warehouse->id,
                type: StockMovementType::SALE_CONSUMPTION,
                quantity: (string) -abs($qty),
                unit_cost: (string) $unitCost,
                source_type: 'pos_sale',
                source_id: $sale->id,
                reason: "POS sale {$sale->number}",
                stock_operation_id: "{$baseOpId}-{$line->id}",
                actor_user_id: $actorId,
                terminal_id: $sale->server_user_id,
            ));

            // Snapshot cost_of_goods_sold on the line for margin reporting
            $line->update([
                'cost_of_goods_sold' => round($unitCost * $qty, 4),
            ]);
        }
    }
}
