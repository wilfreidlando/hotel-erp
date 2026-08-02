<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\SaveInventoryCountLinesInput;
use App\Domain\Inventory\Enums\InventoryCountStatus;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockInventoryCountLine;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * ADR-0027 — Saves (upserts) the counted lines for an inventory count.
 *
 * For each line:
 *  1. Read the current StockLevel.quantity_on_hand (theoretical).
 *  2. Compute variance = counted - theoretical.
 *  3. Persist the line with computed variance_cost.
 *
 * Status must be IN_PROGRESS or AWAITING_VALIDATION.
 */
final class SaveInventoryCountLinesAction extends BaseAction
{
    public function execute(SaveInventoryCountLinesInput $input): StockInventoryCount
    {
        return $this->transaction(function () use ($input): StockInventoryCount {
            /** @var StockInventoryCount $session */
            $session = StockInventoryCount::findOrFail($input->count_id);
            if ($session->status->isTerminal()) {
                throw new RuntimeException("Cannot edit count in status {$session->status->value}.");
            }
            if ($session->status === InventoryCountStatus::DRAFT) {
                $session->transitionTo(InventoryCountStatus::IN_PROGRESS);
            }

            $totalVarianceCost = 0.0;

            foreach ($input->lines as $line) {
                $level = StockLevel::query()
                    ->where('stock_item_id', $line['stock_item_id'])
                    ->where('warehouse_id', $session->warehouse_id)
                    ->first();
                $theoretical = $level ? (float) $level->quantity_on_hand : 0.0;
                $unitCost = $level ? (float) $level->average_cost : 0.0;

                $counted = (float) $line['counted_qty'];
                $variance = $counted - $theoretical;
                $varianceCost = round($variance * $unitCost, 2);

                StockInventoryCountLine::updateOrCreate(
                    [
                        'count_id' => $session->id,
                        'stock_item_id' => $line['stock_item_id'],
                    ],
                    [
                        'id' => UuidV7::generate(),
                        'establishment_id' => $session->establishment_id, // HF1 T7
                        'theoretical_qty' => $theoretical,
                        'counted_qty' => $counted,
                        'variance_qty' => $variance,
                        'unit_cost' => $unitCost,
                        'variance_cost' => $varianceCost,
                        'justification' => $line['justification'] ?? null,
                        'lot_reference' => $line['lot_reference'] ?? null,
                    ],
                );

                $totalVarianceCost += $varianceCost;
            }

            $session->update(['total_variance_cost' => $totalVarianceCost]);
            $session->transitionTo(InventoryCountStatus::AWAITING_VALIDATION);

            return $session->fresh('lines');
        });
    }
}
