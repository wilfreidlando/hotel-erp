<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Pos\Models\PosItem;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Merges two OPEN sales into one (typically the second into the first).
 *
 * The pivot sale's lines are moved to the target, all totals are
 * recomputed. The pivot sale is closed and its table freed.
 */
final class MergePosSalesAction extends BaseAction
{
    public function execute(string $targetSaleId, string $pivotSaleId, string $actorUserId): PosSale
    {
        return $this->transaction(function () use ($targetSaleId, $pivotSaleId, $actorUserId): PosSale {
            /** @var PosSale $target */
            $target = PosSale::findOrFail($targetSaleId);
            /** @var PosSale $pivot */
            $pivot = PosSale::findOrFail($pivotSaleId);

            if ($target->id === $pivot->id) {
                throw new RuntimeException('Cannot merge a sale with itself.');
            }
            if (! $target->isOpen() || ! $pivot->isOpen()) {
                throw new RuntimeException('Both sales must be open to merge.');
            }
            if ($target->establishment_id !== $pivot->establishment_id) {
                throw new RuntimeException('Sales belong to different establishments.');
            }

            // Move lines
            PosSaleLine::where('sale_id', $pivot->id)->update(['sale_id' => $target->id]);

            // Free pivot's table
            if ($pivot->table_id !== null) {
                $pivotTable = PosTable::find($pivot->table_id);
                if ($pivotTable !== null && $pivotTable->status === PosTable::STATUS_OCCUPIED) {
                    $pivotTable->markDirty();
                }
            }

            // Close the pivot
            $pivot->update([
                'status' => PosSale::STATUS_CANCELLED,
                'closed_at' => now(),
                'notes' => trim(($pivot->notes ?? '') . "\nMerged into {$target->number}"),
            ]);

            $target->refresh();
            $target->load('lines');
            $target->recomputeTotals();

            return $target->fresh('lines');
        });
    }
}
