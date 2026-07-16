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
                $taxRate = (float) TaxResolver::snapshotRate(TaxResolver::resolveFor($item));
                // Note: amount here excludes tax — taxes are aggregated at
                // the invoice level by Configuration\Models\Tax.
                MinibarConsumptionLine::create([
                    'consumption_id' => $consumption->id,
                    'inventory_item_id' => $item->id,
                    'product_name' => $item->product_name,
                    'quantity' => $i['quantity'],
                    'unit_price' => $item->unit_price,
                    'amount' => $lineAmount,
                ]);
                $total += $lineAmount;
            }

            $consumption->recomputeTotal();

            $this->emit(new MinibarConsumptionDeclared($consumption, $actorUserId));

            return $consumption->fresh();
        });
    }
}
