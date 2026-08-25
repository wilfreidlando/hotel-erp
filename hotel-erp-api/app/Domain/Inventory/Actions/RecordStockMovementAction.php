<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Events\StockLevelLow;
use App\Domain\Inventory\Events\StockMovementRecorded;
use App\Domain\Inventory\Events\StockOutOfStock;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\EstablishmentInventorySettings;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockLotMovement;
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

            // For OUT movements, check sufficient stock. Lot G (M34 audit) —
            // three policy levels, in order of precedence:
            //   1. INVENTORY_ADJUSTMENT is always accepted (it's how an operator
            //      reconciles the physical count to the system).
            //   2. Per-type `allow_negative_*` flag on
            //      `establishment_inventory_settings` overrides the default.
            //   3. Default (no flag set) = strict, raise InsufficientStockException.
            //      ADR-0029 §5 only allowed this for the POS flow, but the audit
            //      extended the rule per type so an establishment can opt-in for
            //      maintenance / housekeeping / room service when its operational
            //      policy is to alert on shortage rather than block (M34-18).
            if ((float) $input->quantity < 0 && abs((float) $input->quantity) > (float) $level->quantity_on_hand) {
                if ($input->type === StockMovementType::INVENTORY_ADJUSTMENT) {
                    // Always allowed.
                } else {
                    $settings = EstablishmentInventorySettings::forEstablishment($input->establishment_id);
                    if (! $settings->allowsNegative($input->type->value)) {
                        throw new InsufficientStockException(
                            $input->stock_item_id,
                            $input->warehouse_id,
                            abs((float) $input->quantity),
                            (float) $level->quantity_on_hand,
                        );
                    }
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

                // 8. Audit Lot C — record the per-lot breakdown.
                //    Every INBOUND movement (PURCHASE_RECEIPT,
                //    OPENING_BALANCE, RETURN_TO_SUPPLIER positive)
                //    writes a `stock_lot_movements` row carrying the
                //    lot_reference + expiry_date. If the article is
                //    lot-tracked but the operator did not provide a
                //    reference, we auto-generate one — refusing to
                    //    silently drop the row was the whole point of
                //    M34-15 (HACCP).
                $item = StockItem::find($input->stock_item_id);
                if ($item !== null && $this->isInbound($input->type, (float) $input->quantity)) {
                    $lotReference = $input->lot_reference
                        ?? $this->generateLotReference($item, $input);
                    $expiryDate = $input->expiry_date;
                    StockLotMovement::create([
                        'id' => UuidV7::generate(),
                        'establishment_id' => $input->establishment_id,
                        'movement_id' => $movement->id,
                        'stock_item_id' => $input->stock_item_id,
                        'lot_reference' => $lotReference,
                        'quantity' => (string) abs((float) $input->quantity),
                        'expiry_date' => $expiryDate,
                    ]);
                }

                // 9. Emit domain event
                $this->emit(new StockMovementRecorded($movement, $input->actor_user_id ?? 'system'));

                // 10. Threshold checks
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

    /**
     * Inbound direction = strictly positive quantity for receipts
     * and opening balances, strictly negative quantity for OUTBOUND
     * types when we want to record a return to stock. Anything else
     * is a pure movement (no lot to track).
     */
    private function isInbound(StockMovementType $type, float $quantity): bool
    {
        if ($quantity > 0 && in_array($type, [
            StockMovementType::PURCHASE_RECEIPT,
            StockMovementType::OPENING_BALANCE,
            StockMovementType::INVENTORY_ADJUSTMENT,
        ], true)) {
            return true;
        }
        // RETURN_TO_SUPPLIER can be either direction; we only
        // generate a lot when the supplier returns stock to us.
        return $type === StockMovementType::RETURN_TO_SUPPLIER && $quantity < 0;
    }

    /**
     * Generate a default lot reference when the operator did not
     * provide one. Format:
     *   `LOT-{SKU}-{YYYYMMDD}-{seq}`
     * where `seq` is the count of existing lots for this article + 1.
     */
    private function generateLotReference(StockItem $item, RecordStockMovementInput $input): string
    {
        $base = sprintf('LOT-%s-%s', $item->sku, now()->format('Ymd'));
        $existing = StockLotMovement::query()
            ->where('stock_item_id', $item->id)
            ->where('lot_reference', 'like', $base . '%')
            ->count();
        return $existing > 0 ? sprintf('%s-%d', $base, $existing + 1) : $base;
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
