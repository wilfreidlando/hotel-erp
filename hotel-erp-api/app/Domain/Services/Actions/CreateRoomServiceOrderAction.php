<?php

declare(strict_types=1);

namespace App\Domain\Services\Actions;

use App\Domain\Configuration\Services\TaxResolver;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Services\Actions\Inputs\CreateRoomServiceOrderInput;
use App\Domain\Services\Events\RoomServiceOrderCreated;
use App\Domain\Services\Models\RoomServiceItem;
use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Services\Models\ServiceOrderLine;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Create a Room Service order (Module 20).
 *
 * Reuses:
 *   - `TaxResolver::resolveFor($item)` — centralizes the rate lookup
 *     against `Configuration\Models\Tax` so a rate change in
 *     Configuration is picked up automatically on new orders.
 *   - `ServiceOrder` aggregate — shared shape with Laundry / Spa /
 *     Conference / Events so future reports aggregate cleanly.
 *
 * On `post_to_folio`, `RecordPaymentAction` would be invoked (out of
 * scope for V1 — handled by a separate dispatcher listener).
 */
final class CreateRoomServiceOrderAction extends BaseAction
{
    public function execute(CreateRoomServiceOrderInput $input, string $actorUserId): ServiceOrder
    {
        return $this->transaction(function () use ($input, $actorUserId): ServiceOrder {
            $today = Carbon::today();
            $countToday = ServiceOrder::query()
                ->where('establishment_id', $input->establishment_id)
                ->whereDate('created_at', $today)
                ->withTrashed()
                ->count();
            $sequence = str_pad((string) ($countToday + 1), 4, '0', STR_PAD_LEFT);
            $reference = sprintf('RS-%s-%s', $today->format('Ymd'), $sequence);

            /** @var Establishment $est */
            $est = Establishment::findOrFail($input->establishment_id);
            $order = ServiceOrder::create([
                'establishment_id' => $input->establishment_id,
                'reference' => $reference,
                'source' => ServiceOrder::SOURCE_ROOM_SERVICE,
                'reservation_id' => $input->reservation_id,
                'guest_id' => $input->guest_id,
                'guest_name' => $input->guest_name,
                'room_id' => $input->room_id,
                'room_number' => $input->room_number,
                'status' => ServiceOrder::STATUS_SUBMITTED,
                'priority' => $input->priority,
                'channel' => $input->channel,
                'subtotal' => 0,
                'tax_amount' => 0,
                'total' => 0,
                'currency' => $est->currency ?? 'EUR',
                'notes' => $input->notes,
                'requested_for' => $input->requested_for,
                'created_by_user_id' => $actorUserId,
            ]);

            $sortOrder = 0;
            $subtotal = 0.0;
            $taxTotal = 0.0;
            foreach ($input->lines as $lineData) {
                $sortOrder++;
                /** @var RoomServiceItem $item */
                $item = RoomServiceItem::findOrFail($lineData['item_id']);

                $amount = round((float) $item->price * $lineData['quantity'], 2);
                // Reuse the centralized tax resolver — see TaxResolver.
                $taxRate = (float) TaxResolver::snapshotRate(TaxResolver::resolveFor($item));
                $taxAmount = round($amount * $taxRate, 2);

                ServiceOrderLine::create([
                    'order_id' => $order->id,
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'unit_price' => $item->price,
                    'quantity' => $lineData['quantity'],
                    'amount' => $amount,
                    'modifiers' => $lineData['modifiers'] ?: null,
                    'notes' => $lineData['notes'] ?? null,
                    'sort_order' => $sortOrder,
                ]);

                $subtotal += $amount;
                $taxTotal += $taxAmount;
            }

            $order->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total' => $subtotal + $taxTotal,
            ]);

            $this->emit(new RoomServiceOrderCreated($order));

            return $order->fresh();
        });
    }
}
