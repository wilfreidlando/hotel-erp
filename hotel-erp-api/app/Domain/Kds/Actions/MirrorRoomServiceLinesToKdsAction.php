<?php

declare(strict_types=1);

namespace App\Domain\Kds\Actions;

use App\Domain\Kds\Events\KitchenTicketMirrored;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Services\Models\ServiceOrderLine;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\Event;

/**
 * KDS mirror — PR #3.2 (room service → cuisine routing).
 *
 * When a room-service order is created with lines whose items carry a
 * `station` (BAR / KITCHEN / PASTRY / BARISTA), the kitchen display
 * system needs to see those lines too. Without this mirror, the room
 * service would silently bypass the KDS — a cook would never see
 * the burger the guest ordered from their room.
 *
 * Strategy:
 *   - For each `ServiceOrderLine` whose `RoomServiceItem.station` is
 *     non-null, create a mirror `PosSaleLine` on a "shadow" PosSale
 *     created on the fly.
 *   - The shadow PosSale carries the channel `ROOM_SERVICE` and a
 *     `reference` derived from `service_orders.reference` (prefixed
 *     `RS-` to make the KDS line easy to attribute).
 *   - Status of the mirror line starts at `sent_to_kitchen` — the
 *     room-service order has been "submitted" already.
 *   - The mirror lines are read by the existing KDS endpoint
 *     (`GET /establishment/pos/kitchen/tickets?station=`) which
 *     already filters by station.
 *
 * Idempotency: the mirror `pos_sales.number` is built deterministically
 * from the source `service_orders.reference` — a re-run produces the
 * same shadow PosSale (no duplicates). The mirror line's `item_sku`
 * is the source line's id, which is unique within the order.
 *
 * Listener wiring: `DecrementStockFromRoomServiceListener` consumes
 * `RoomServiceOrderCreated` and decrements stock on the **source**
 * `service_order_lines` — the mirror lines exist for the KDS view
 * only and do not trigger a second decrement.
 */
final class MirrorRoomServiceLinesToKdsAction extends BaseAction
{
    public function execute(ServiceOrder $order): int
    {
        if ($order->source !== ServiceOrder::SOURCE_ROOM_SERVICE) {
            return 0;
        }

        $mirrored = 0;
        foreach ($order->lines()->get() as $line) {
            if ($line->item === null || $line->item->station === null || $line->item->station === '') {
                // No station → no kitchen station routing. Skip.
                continue;
            }

            $shadow = $this->ensureShadowSale($order);
            $this->ensureMirrorLine($shadow, $line);
            $mirrored++;
        }

        if ($mirrored > 0) {
            $shadow = $this->ensureShadowSale($order);
            Event::dispatch(new KitchenTicketMirrored(
                sale: $shadow->fresh(),
                establishmentId: $order->establishment_id,
            ));
        }

        return $mirrored;
    }

    /**
     * Idempotent shadow PosSale — one per source ServiceOrder. The
     * `number` is derived from the service order reference so a
     * re-run lands on the same row.
     */
    private function ensureShadowSale(ServiceOrder $order): PosSale
    {
        $shadow = PosSale::query()
            ->where('establishment_id', $order->establishment_id)
            ->where('reference', 'mirror:'.$order->reference)
            ->first();

        if ($shadow !== null) {
            return $shadow;
        }

        return PosSale::create([
            'establishment_id' => $order->establishment_id,
            'reference' => 'mirror:'.$order->reference,
            'number' => 'RS-'.$order->reference,
            'channel' => 'ROOM_SERVICE',
            'status' => PosSale::STATUS_OPEN,
            'server_user_id' => $order->created_by_user_id ?? '00000000-0000-0000-0000-000000000000',
            'currency' => $order->currency ?? 'XAF',
            'opened_at' => $order->created_at ?? now(),
        ]);
    }

    private function ensureMirrorLine(PosSale $shadow, ServiceOrderLine $line): PosSaleLine
    {
        $existing = PosSaleLine::query()
            ->where('sale_id', $shadow->id)
            ->where('item_sku', $line->id)
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        // Room-number prefix on the mirror note so the KDS card
        // displays "Chambre 204 — [original note]". The kitchen
        // never has to ask the serveur which room the order is for.
        $mirrorNote = $line->order->room_number
            ? "Chambre {$line->order->room_number}".($line->notes ? " — {$line->notes}" : "")
            : ($line->notes ?? null);

        return PosSaleLine::create([
            'sale_id' => $shadow->id,
            'item_id' => $line->item_id,
            'item_name' => $line->item_name,
            'item_sku' => $line->id,
            'station' => $line->item->station,
            'quantity' => $line->quantity,
            'unit_price' => $line->unit_price,
            'amount' => $line->amount,
            'tax_rate' => $line->tax_rate ?? 0,
            'tax_amount' => $line->tax_amount ?? 0,
            'currency' => $shadow->currency,
            'modifiers' => $line->modifiers,
            'notes' => $mirrorNote,
            'status' => 'sent_to_kitchen',
            'sent_at' => now(),
        ]);
    }
}
