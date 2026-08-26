<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Events\StockLevelLow;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\Event;

/**
 * Replenish a minibar — M17-É2 (closes "Le réapprovisionnement d'une
 * chambre n'est pas traité").
 *
 * Used by housekeeping after a room reset, or by the central store to
 * feed the per-room minibar warehouse. The caller resolves the
 * `StockItem` and `StockWarehouse` (typically `MINIBAR_STOCK`); this
 * action only records the signed-positive stock movement.
 *
 * Idempotency (ADR-0029 §4): the caller-supplied
 * `stock_operation_id` is the idempotency key. The default
 * (`minibar_replenishment:<item_id>:<iso_date>`) is enough for the
 * typical daily housekeeping run — re-running with the same
 * StockItem on the same day upserts.
 */
final class ReplenishMinibarAction extends BaseAction
{
    public function execute(
        string $stockItemId,
        string $warehouseId,
        float $quantity,
        string $actorUserId,
        ?string $stockOperationId = null,
    ): void {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Replenishment quantity must be positive.');
        }

        /** @var StockItem|null $stockItem */
        $stockItem = StockItem::find($stockItemId);
        if ($stockItem === null) {
            throw new \RuntimeException("Stock item {$stockItemId} not found.");
        }

        /** @var StockWarehouse|null $warehouse */
        $warehouse = StockWarehouse::find($warehouseId);
        if ($warehouse === null) {
            throw new \RuntimeException("Warehouse {$warehouseId} not found.");
        }

        $operationId = $stockOperationId
            ?? sprintf('minibar_replenishment:%s:%s', $stockItemId, now()->toDateString());

        $this->transaction(function () use ($stockItem, $warehouse, $quantity, $actorUserId, $operationId): void {
            // The replenishment itself is just a stock IN movement.
            // We delegate to RecordStockMovementAction for the
            // signature + audit trail consistency.
            $recordMovement = app(RecordStockMovementAction::class);
            $recordMovement->execute(new RecordStockMovementInput(
                establishment_id: (string) $warehouse->establishment_id,
                stock_item_id: $stockItem->id,
                warehouse_id: $warehouse->id,
                type: StockMovementType::MINIBAR_REPLENISHMENT,
                quantity: (string) $quantity,
                unit_cost: (string) $stockItem->cost_price,
                occurred_at: now(),
                source_type: 'minibar_replenishment',
                source_id: $operationId,
                stock_operation_id: $operationId,
                actor_user_id: $actorUserId,
                notes: 'Minibar replenishment',
            ));

            // Threshold alert — same fan-out as consumption.
            $recomputed = $stockItem->fresh();
            if ($recomputed !== null
                && (float) $recomputed->quantity_on_hand <= (float) $recomputed->reorder_threshold
            ) {
                Event::dispatch(new StockLevelLow(
                    stockItem: $recomputed,
                    establishmentId: (string) $warehouse->establishment_id,
                ));
            }
        });
    }
}
