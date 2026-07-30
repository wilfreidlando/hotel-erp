<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\InventoryCountStatus;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Events\InventoryCountValidated;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * ADR-0027 — Validates a pending inventory count.
 *
 * For each line with non-zero variance, creates an INVENTORY_ADJUSTMENT
 * movement that brings the stock level to the counted quantity.
 *
 * Manager-level authorization required (caller responsibility).
 */
final class ValidateInventoryCountAction extends BaseAction
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
    ) {}

    public function execute(string $countId, string $actorUserId): StockInventoryCount
    {
        return $this->transaction(function () use ($countId, $actorUserId): StockInventoryCount {
            /** @var StockInventoryCount $session */
            $session = StockInventoryCount::with('lines')->findOrFail($countId);
            if ($session->status !== InventoryCountStatus::AWAITING_VALIDATION) {
                throw new RuntimeException(
                    "Cannot validate count in status {$session->status->value}. Must be AWAITING_VALIDATION."
                );
            }

            $totalVarianceCost = 0.0;

            foreach ($session->lines as $line) {
                if (abs((float) $line->variance_qty) < 0.0005) {
                    continue;
                }
                $signedVariance = (float) $line->variance_qty;
                $opId = 'inv-count-' . $session->id . '-' . $line->stock_item_id;

                $this->recordMovement->execute(new RecordStockMovementInput(
                    establishment_id: $session->establishment_id,
                    stock_item_id: $line->stock_item_id,
                    warehouse_id: $session->warehouse_id,
                    type: StockMovementType::INVENTORY_ADJUSTMENT,
                    quantity: (string) $signedVariance,
                    unit_cost: (string) $line->unit_cost,
                    source_type: 'inventory_count',
                    source_id: $session->id,
                    reason: $line->justification ?? "Inventory count {$session->reference}",
                    stock_operation_id: $opId,
                    actor_user_id: $actorUserId,
                ));

                $totalVarianceCost += (float) $line->variance_cost;
            }

            $session->update([
                'validated_by' => $actorUserId,
                'validated_at' => now(),
                'total_variance_cost' => $totalVarianceCost,
            ]);
            $session->transitionTo(InventoryCountStatus::VALIDATED);

            $this->emit(new InventoryCountValidated($session, $actorUserId, $totalVarianceCost));

            return $session->fresh('lines');
        });
    }
}
