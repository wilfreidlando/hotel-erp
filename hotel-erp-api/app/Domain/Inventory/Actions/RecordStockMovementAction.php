<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Events\StockLevelLow;
use App\Domain\Inventory\Events\StockMovementRecorded;
use App\Domain\Inventory\Events\StockOutOfStock;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;
use App\Support\Ids\UuidV7;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * ADR-0027 — Records a stock movement (single source of truth).
 *
 * Idempotent on `stock_operation_id`. If a movement with the same key
 * already exists, returns it without re-writing.
 *
 * Performs inline:
 *  1. Look up / create the StockLevel row for (item, warehouse).
 *  2. Update quantity_on_hand and average_cost (AVG_COST method).
 *  3. Check min_stock threshold → emit StockLevelLow if reached.
 *  4. Check zero → emit StockOutOfStock.
 *
 * Returns the StockMovement row.
 */
final class RecordStockMovementAction extends BaseAction
{
    /**
     * Chantier 5, Lot 6 (D-065) — migré de `LamportCounter`
     * (`app/Domain/Inventory/Services/LamportCounter.php`, retirée)
     * vers le service unifié `LamportClock` (Redis + repli Postgres,
     * déjà utilisé par Chambres/Réservations/Maintenance). Le scope
     * `'inventory_stock_movements'` est conservé pour ne jamais
     * collisionner avec la séquence des réservations.
     */
    public function __construct(
        private readonly LamportClock $lamport,
    ) {}

    public function execute(RecordStockMovementInput $input): StockMovement
    {
        return $this->transaction(function () use ($input): StockMovement {
            $operationId = $input->stock_operation_id ?? UuidV7::generate();

            // 1. Idempotency check — defense in depth.
            // The DB-level UNIQUE(stock_operation_id) constraint
            // guarantees correctness even under concurrent insert
            // races. We catch the unique violation and return the
            // existing row, making the operation effectively
            // idempotent at the application layer too.
            $existing = StockMovement::query()
                ->where('stock_operation_id', $operationId)
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            // 2. Resolve / create the StockLevel row
            $level = StockLevel::query()
                ->where('stock_item_id', $input->stock_item_id)
                ->where('warehouse_id', $input->warehouse_id)
                ->first();
            if ($level === null) {
                $level = StockLevel::create([
                    'id' => UuidV7::generate(),
                    'establishment_id' => $input->establishment_id,
                    'stock_item_id' => $input->stock_item_id,
                    'warehouse_id' => $input->warehouse_id,
                    'quantity_on_hand' => 0,
                    'quantity_reserved' => 0,
                    'average_cost' => 0,
                ]);
            }

            // 3. Compute new quantity_on_hand + average_cost
            $newQty = (float) $level->quantity_on_hand + (float) $input->quantity;

            // For OUT movements, check sufficient stock (unless pure stock count adjustment)
            if ((float) $input->quantity < 0 && abs((float) $input->quantity) > (float) $level->quantity_on_hand) {
                if ($input->type !== StockMovementType::INVENTORY_ADJUSTMENT) {
                    throw new InsufficientStockException(
                        $input->stock_item_id,
                        $input->warehouse_id,
                        abs((float) $input->quantity),
                        (float) $level->quantity_on_hand,
                    );
                }
            }

            $newAvgCost = $this->computeNewAverageCost(
                currentQty: (float) $level->quantity_on_hand,
                currentAvgCost: (float) $level->average_cost,
                incomingQty: (float) $input->quantity,
                incomingUnitCost: (float) $input->unit_cost,
                type: $input->type,
            );

            // 4. ADR-0004 — increment the Lamport clock per
            //    establishment. We use a server-side counter so
            //    the sequence is monotone even when the
            //    stock_operation_id is client-generated and the
            //    caller cannot supply a seq.
            $lamportSeq = $input->lamport_seq > 0
                ? $input->lamport_seq
                : $this->lamport->next($input->establishment_id, 'inventory_stock_movements');

            // 5. Persist movement. If two concurrent transactions
            //    race past the SELECT check above, one will get a
            //    unique violation on stock_operation_id — we catch
            //    it and return the winner's row.
            $movement = null;
            try {
                $movement = StockMovement::create([
                    'id' => $input->id ?? UuidV7::generate(),
                    'establishment_id' => $input->establishment_id,
                    'stock_item_id' => $input->stock_item_id,
                    'warehouse_id' => $input->warehouse_id,
                    'type' => $input->type->value,
                    'quantity' => $input->quantity,
                    'unit_cost' => $input->unit_cost,
                    'total_cost' => round(((float) $input->quantity) * ((float) $input->unit_cost), 2),
                    'source_type' => $input->source_type,
                    'source_id' => $input->source_id,
                    'reason' => $input->reason,
                    'stock_operation_id' => $operationId,
                    'actor_user_id' => $input->actor_user_id,
                    'terminal_id' => $input->terminal_id,
                    'occurred_at' => $input->occurred_at ?? now(),
                    'created_offline' => $input->created_offline,
                    'lamport_seq' => $lamportSeq,
                    'synced_at' => $input->created_offline ? now() : null,
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // Concurrent insert lost the race. Return the
                // winning row.
                $movement = StockMovement::query()
                    ->where('stock_operation_id', $operationId)
                    ->firstOrFail();
            }

            // 6. Update level (skip if the row we got back is a
            //    previously-inserted duplicate — its level was
            //    already updated by the winning transaction).
            if ($movement->wasRecentlyCreated) {
                $level->update([
                    'quantity_on_hand' => $newQty,
                    'average_cost' => $newAvgCost,
                    'last_movement_at' => $movement->occurred_at,
                ]);

                // 7. Sync stock_item cost_price if inbound.
                //    Use a small epsilon to avoid clobbering a
                //    master price with a rounding-zero.
                if ($input->type === StockMovementType::PURCHASE_RECEIPT && (float) $input->unit_cost > 0.0001) {
                    StockItem::query()
                        ->where('id', $input->stock_item_id)
                        ->update(['cost_price' => $input->unit_cost]);
                }

                // 8. Emit domain event
                $this->emit(new StockMovementRecorded($movement, $input->actor_user_id ?? 'system'));

                // 9. Threshold checks
                $item = StockItem::find($input->stock_item_id);
                $warehouse = \App\Domain\Inventory\Models\StockWarehouse::find($input->warehouse_id);
                if ($item && $warehouse) {
                    if ($newQty <= 0.0005) {
                        $this->emit(new StockOutOfStock($item, $warehouse));
                    } elseif ((float) $item->min_stock > 0 && $newQty <= (float) $item->min_stock) {
                        $this->emit(new StockLevelLow($item, $warehouse, $newQty, (float) $item->min_stock));
                    }
                }
            }

            return $movement->fresh();
        });
    }

    private function computeNewAverageCost(
        float $currentQty,
        float $currentAvgCost,
        float $incomingQty,
        float $incomingUnitCost,
        StockMovementType $type,
    ): float {
        // Only PURCHASE_RECEIPT + OPENING_BALANCE impact the average cost.
        if ($type !== StockMovementType::PURCHASE_RECEIPT
            && $type !== StockMovementType::OPENING_BALANCE) {
            return $currentAvgCost;
        }
        if ($incomingQty <= 0) {
            return $currentAvgCost;
        }
        $totalValue = ($currentQty * $currentAvgCost) + ($incomingQty * $incomingUnitCost);
        $totalQty = $currentQty + $incomingQty;
        if ($totalQty <= 0) {
            return $currentAvgCost;
        }
        return round($totalValue / $totalQty, 4);
    }
}
