<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Housekeeping\Events\HousekeepingTaskCompleted;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Services\StockConsumptionService;
use Illuminate\Support\Facades\Log;

/**
 * ADR-0029 §3 — Decrement stock on housekeeping task completion.
 *
 * Chantier 9 — M34-1/X2 ("M34 ← M15 : Consommation de produits
 * d'entretien"). `products_used` (JSONB, `HousekeepingTask::$fillable`)
 * existed since the table's creation but nothing ever wrote nor read
 * it as a stock signal — see {@see \App\Domain\Housekeeping\Actions\CompleteHousekeepingTaskAction}
 * for the write side. Each entry is `['stock_item_id' => ..., 'quantity' => ...]`;
 * malformed entries are skipped, same tolerance as the write side.
 *
 * NOT queued — same reasoning as the POS/minibar/maintenance
 * decrement listeners in this namespace (ADR-0029 §7): must run
 * inline with the task-completion transaction.
 */
final class DecrementStockFromHousekeepingListener
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
        private readonly StockConsumptionService $resolver,
    ) {}

    public function handle(HousekeepingTaskCompleted $event): void
    {
        $task = HousekeepingTask::find($event->task->id);
        if ($task === null || ! is_array($task->products_used)) {
            return;
        }

        $baseOpId = 'housekeeping-task-' . $task->id;

        foreach ($task->products_used as $index => $entry) {
            $stockItemId = is_array($entry) ? ($entry['stock_item_id'] ?? null) : null;
            $quantity = is_array($entry) ? ($entry['quantity'] ?? null) : null;
            if (! is_string($stockItemId) || $stockItemId === '' || ! is_numeric($quantity) || (float) $quantity <= 0) {
                continue;
            }

            $stockItem = StockItem::find($stockItemId);
            if ($stockItem === null) {
                continue;
            }

            try {
                $warehouse = $this->resolver->resolveTargetWarehouse(
                    establishmentId: $task->establishment_id,
                    station: 'HOUSEKEEPING',
                    stockItem: $stockItem,
                );
            } catch (\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException $e) {
                Log::warning('Stock warehouse not configured for housekeeping consumption', [
                    'task_id' => $task->id,
                    'stock_item_id' => $stockItem->id,
                ]);
                continue;
            }

            $qty = (float) $quantity;
            $unitCost = (float) $stockItem->cost_price;

            $this->recordMovement->execute(new RecordStockMovementInput(
                establishment_id: $task->establishment_id,
                stock_item_id: $stockItem->id,
                warehouse_id: $warehouse->id,
                type: StockMovementType::HOUSEKEEPING_CONSUMPTION,
                quantity: (string) -abs($qty),
                unit_cost: (string) $unitCost,
                source_type: 'housekeeping_task',
                source_id: $task->id,
                reason: "Housekeeping task {$task->id}",
                stock_operation_id: "{$baseOpId}-{$index}",
                actor_user_id: $event->actorId,
            ));
        }
    }
}
