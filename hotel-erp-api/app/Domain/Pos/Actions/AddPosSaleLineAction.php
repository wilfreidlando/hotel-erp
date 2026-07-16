<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Actions\Inputs\AddPosLineInput;
use App\Domain\Pos\Events\PosSaleLineAdded;
use App\Domain\Pos\Models\PosItem;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Support\BaseAction;

/**
 * Adds a line to an existing POS sale.
 *
 * Snapshots the item price at the moment of the line (cancellation or
 * later edits never alter a recorded sale). Recomputes the sale totals.
 */
final class AddPosSaleLineAction extends BaseAction
{
    public function execute(AddPosLineInput $input): PosSaleLine
    {
        return $this->transaction(function () use ($input): PosSaleLine {
            $sale = PosSale::findOrFail($input->sale_id);
            if (! $sale->isOpen()) {
                throw new \RuntimeException(
                    "Cannot add lines to a non-open sale (current status: {$sale->status}).",
                );
            }

            /** @var PosItem $item */
            $item = PosItem::findOrFail($input->item_id);

            $lineAmount = round((float) $item->price * $input->quantity, 2);
            // Snapshot the tax rate from the centralized Tax config.
            // Future changes to the Tax won't retroactively modify this
            // historical line — the rate is frozen at issue time.
            $tax = \App\Domain\Configuration\Services\TaxResolver::resolveFor($item);
            $taxRate = (float) \App\Domain\Configuration\Services\TaxResolver::snapshotRate($tax);
            $taxAmount = round($lineAmount * $taxRate, 2);

            $line = PosSaleLine::create([
                'sale_id' => $sale->id,
                'item_id' => $item->id,
                'item_name' => $item->name,
                'item_sku' => $item->sku,
                'station' => $item->station,
                'quantity' => $input->quantity,
                'unit_price' => $item->price,
                'amount' => $lineAmount,
                'tax_rate' => $taxRate,
                'tax_id' => $tax?->id,
                'tax_amount' => $taxAmount,
                'modifiers' => $input->modifiers ?: null,
                'notes' => $input->notes,
                'status' => PosSaleLine::STATUS_DRAFT,
                'sort_order' => (int) $sale->lines()->count() + 1,
            ]);

            $sale->refresh();
            $sale->recomputeTotals();

            $this->emit(new PosSaleLineAdded($line, $sale->id));

            return $line;
        });
    }
}
