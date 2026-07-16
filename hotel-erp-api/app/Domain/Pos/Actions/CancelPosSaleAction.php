<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Events\PosSaleCancelled;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Support\BaseAction;

/**
 * Cancel an open POS sale (manager void).
 *
 * Cancelling frees the table and emits a PosSaleCancelled event for the
 * audit trail + analytics (cancellation rate by hour, by server, by
 * reason).
 */
final class CancelPosSaleAction extends BaseAction
{
    public function execute(string $saleId, string $reason, string $actorUserId): PosSale
    {
        return $this->transaction(function () use ($saleId, $reason, $actorUserId): PosSale {
            /** @var PosSale $sale */
            $sale = PosSale::findOrFail($saleId);
            if (! $sale->isOpen()) {
                throw new \RuntimeException(
                    "Cannot cancel a non-open sale (current status: {$sale->status}).",
                );
            }

            $sale->update([
                'status' => PosSale::STATUS_CANCELLED,
                'closed_at' => now(),
                'notes' => trim(($sale->notes ?? '') . "\n[CANCELLED] $reason"),
            ]);

            if ($sale->table_id !== null) {
                /** @var PosTable $table */
                $table = PosTable::find($sale->table_id);
                if ($table !== null) {
                    $table->update(['status' => PosTable::STATUS_FREE]);
                }
            }

            $this->emit(new PosSaleCancelled($sale, $reason, $actorUserId));

            return $sale->fresh();
        });
    }
}
