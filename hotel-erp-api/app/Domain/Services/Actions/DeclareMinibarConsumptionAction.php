<?php

declare(strict_types=1);

namespace App\Domain\Services\Actions;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Configuration\Services\TaxResolver;
use App\Domain\Services\Actions\Inputs\DeclareMinibarConsumptionInput;
use App\Domain\Services\Events\MinibarConsumptionDeclared;
use App\Domain\Services\Models\MinibarConsumption;
use App\Domain\Services\Models\MinibarConsumptionLine;
use App\Domain\Services\Models\MinibarInventoryItem;
use App\Domain\Support\BaseAction;

/**
 * Declare a minibar consumption (Module 17).
 *
 * Reuses:
 *   - `TaxResolver::resolveFor($item)` — central tax lookup
 *   - `RecordPaymentAction` (implicit via the folio charge pipeline —
 *     here we expose the consumption; posting to folio happens in the
 *     billing layer when the Folio is settled).
 *
 * The total amount is computed server-side; the client never sends a
 * price. This prevents tampering at the housekeeping level.
 */
final class DeclareMinibarConsumptionAction extends BaseAction
{
    public function execute(DeclareMinibarConsumptionInput $input, string $actorUserId): MinibarConsumption
    {
        return $this->transaction(function () use ($input, $actorUserId): MinibarConsumption {
            $consumption = MinibarConsumption::create([
                'establishment_id' => $input->establishment_id,
                'reservation_id' => $input->reservation_id,
                'room_id' => $input->room_id,
                'declared_by_user_id' => $actorUserId,
                'declared_at' => now(),
                'total_amount' => 0,
            ]);

            $total = 0.0;
            foreach ($input->items as $i) {
                /** @var MinibarInventoryItem $item */
                $item = MinibarInventoryItem::findOrFail($i['inventory_item_id']);
                $lineAmount = round((float) $item->unit_price * $i['quantity'], 2);
                // M6-M2 — snapshot tax on the line, not just on the
                // aggregate. Persisting tax_id / tax_rate / tax_amount
                // here closes M6-M2 for minibar.
                $tax = TaxResolver::resolveFor($item);
                $taxRate = (float) TaxResolver::snapshotRate($tax);
                $taxAmount = round($lineAmount * $taxRate, 2);

                MinibarConsumptionLine::create([
                    'consumption_id' => $consumption->id,
                    'inventory_item_id' => $item->id,
                    'product_name' => $item->product_name,
                    'quantity' => $i['quantity'],
                    'unit_price' => $item->unit_price,
                    'amount' => $lineAmount,
                    'tax_id' => $tax?->id,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'currency' => $consumption->establishment?->currency ?? 'XAF',
                ]);
                $total += $lineAmount;
            }

            $consumption->recomputeTotal();

            $this->emit(new MinibarConsumptionDeclared($consumption, $actorUserId));

            return $consumption->fresh();
        });
    }
}
