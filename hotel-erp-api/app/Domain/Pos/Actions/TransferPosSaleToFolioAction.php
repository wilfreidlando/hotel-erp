<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Events\PosSaleTransferredToFolio;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\BelongsToTenant;

/**
 * Transfer a sale to the guest's folio (room-charge flow, mid-stay).
 *
 * Used when a hotel resident who initially paid cash at the table later
 * decides to charge the bill to the room. The sale's total becomes a
 * folio line via the Billing layer (out of scope here — fired as
 * domain event for the Billing listener to consume).
 */
final class TransferPosSaleToFolioAction extends BaseAction
{
    public function execute(string $saleId, string $folioId, string $actorUserId): PosSale
    {
        return $this->transaction(function () use ($saleId, $folioId, $actorUserId): PosSale {
            /** @var PosSale $sale */
            $sale = PosSale::findOrFail($saleId);
            if ($sale->folio_id !== null && $sale->folio_id !== $folioId) {
                throw new \RuntimeException(
                    "Sale {$sale->number} is already linked to another folio.",
                );
            }
            if ($sale->isSettled()) {
                throw new \RuntimeException(
                    "Cannot transfer a settled sale — issue a credit note instead.",
                );
            }

            $sale->update([
                'folio_id' => $folioId,
                'channel' => PosSale::CHANNEL_ROOM_CHARGE,
            ]);

            $this->emit(new PosSaleTransferredToFolio($sale, $folioId, $actorUserId));

            return $sale->fresh();
        });
    }
}
