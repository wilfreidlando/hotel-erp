<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Services\Events\MinibarConsumptionDeclared;
use App\Domain\Inventory\Services\StockConsumptionService;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Services\Models\MinibarConsumption;
use Illuminate\Support\Facades\Log;

/**
 * ADR-0029 §1 — Decrement stock on minibar consumption declaration.
 *
 * Chantier 9 — NOT queued, deliberately. Same reasoning as
 * {@see \App\Listeners\Inventory\DecrementStockFromPosSaleListener}
 * (ADR-0029 §7) : `implements ShouldQueue` made this genuinely
 * asynchronous on this deployment (`QUEUE_CONNECTION=redis`).
 */
final class DecrementStockFromMinibarListener
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
        private readonly StockConsumptionService $resolver,
    ) {}

    public function handle(MinibarConsumptionDeclared $event): void
    {
        $consumption = MinibarConsumption::with('lines.inventoryItem')->find($event->consumption->id);
        if ($consumption === null) {
            return;
        }

        $baseOpId = 'minibar-' . $consumption->id;

        foreach ($consumption->lines as $line) {
            $invItem = $line->inventoryItem;
            if ($invItem === null || $invItem->stock_item_id === null) {
                continue;
            }
            $stockItem = \App\Domain\Inventory\Models\StockItem::find($invItem->stock_item_id);
            if ($stockItem === null) {
                continue;
            }

            try {
                $warehouse = $this->resolver->resolveTargetWarehouse(
                    establishmentId: $consumption->establishment_id,
                    station: 'MINIBAR',
                    stockItem: $stockItem,
                );
            } catch (\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException $e) {
                Log::warning('Stock warehouse not configured for minibar', [
                    'consumption_id' => $consumption->id,
                    'line_id' => $line->id,
                    'stock_item_id' => $stockItem->id,
                ]);
                continue;
            }

            $qty = (float) $line->quantity;
            $unitCost = (float) $stockItem->cost_price;

            $this->recordMovement->execute(new RecordStockMovementInput(
                establishment_id: $consumption->establishment_id,
                stock_item_id: $stockItem->id,
                warehouse_id: $warehouse->id,
                type: StockMovementType::MINIBAR_CONSUMPTION,
                quantity: (string) -abs($qty),
                unit_cost: (string) $unitCost,
                source_type: 'minibar_consumption',
                source_id: $consumption->id,
                reason: "Minibar consumption",
                stock_operation_id: "{$baseOpId}-{$line->id}",
                actor_user_id: $consumption->declared_by_user_id,
            ));
        }
    }
}
