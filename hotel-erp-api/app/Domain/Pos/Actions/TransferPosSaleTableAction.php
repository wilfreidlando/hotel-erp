<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Events\PosSaleLineAdded;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Move a sale to another table (or no table for take-away).
 * Used when a server realizes the order belongs to a different table.
 */
final class TransferPosSaleTableAction extends BaseAction
{
    public function execute(string $saleId, ?string $targetTableId, string $actorUserId): PosSale
    {
        return $this->transaction(function () use ($saleId, $targetTableId, $actorUserId): PosSale {
            /** @var PosSale $sale */
            $sale = PosSale::findOrFail($saleId);
            if (! $sale->isOpen()) {
                throw new RuntimeException("Cannot transfer non-open sale (status: {$sale->status}).");
            }

            $previousTableId = $sale->table_id;

            // Free the previous table
            if ($previousTableId !== null) {
                $prevTable = PosTable::find($previousTableId);
                if ($prevTable !== null && $prevTable->status === PosTable::STATUS_OCCUPIED) {
                    $prevTable->markDirty();
                }
            }

            // Occupy the new table
            if ($targetTableId !== null) {
                $newTable = PosTable::findOrFail($targetTableId);
                if ($newTable->status !== PosTable::STATUS_FREE) {
                    throw new RuntimeException(
                        "Target table {$newTable->number} is not free (current status: {$newTable->status})."
                    );
                }
                $newTable->markOccupied();
            }

            $sale->update(['table_id' => $targetTableId]);

            return $sale->fresh();
        });
    }
}
