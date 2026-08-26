<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Listeners;

use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Folio\Exceptions\FolioNotChargeableException;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Services\FolioChargeabilityGuard;
use App\Domain\Pos\Events\PosSaleTransferredToFolio;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Services\Events\MinibarConsumptionDeclared;
use App\Domain\Services\Events\RoomServiceOrderCreated;
use App\Domain\Settlement\Exceptions\UnresolvedSettlementTargetException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Generic listener that turns every "consumption" event into one (or
 * more) `FolioCharge` rows.
 *
 * Listens to:
 *   - PosSaleTransferredToFolio      — a POS sale is mid-stay reclassified
 *                                     to ROOM_CHARGE. Each line becomes a
 *                                     FolioCharge (closes F2).
 *   - RoomServiceOrderCreated        — a room-service order is created
 *                                     and posted to the guest's folio
 *                                     (closes F3). Wired to the order's
 *                                     lifecycle event so the order becomes
 *                                     a folio charge as soon as the
 *                                     operator decides the order is on
 *                                     its way; the cash settle itself
 *                                     happens via SettlementService.
 *   - MinibarConsumptionDeclared     — a minibar consumption declared by
 *                                     housekeeping/housekeeper is posted
 *                                     to the guest's folio (closes F4).
 *
 * Idempotency (ADR-0049): the (source_type, source_id, line_id) key is
 * composed as the `idempotency_key` passed to PostChargeAction, which
 * already de-duplicates by it. A replay of the same event is a no-op.
 *
 * NOT queued — the post-charge happens inside the source event's
 * transaction. If the source event rolls back, the folio charge rolls
 * back too. This matches ADR-0029 §7 (event-driven listeners for stock
 * decrement run inline; the same rationale applies to money-movement
 * listeners).
 */
final class PostServiceOrderToFolioListener
{
    public function __construct(
        private readonly PostChargeAction $postCharge,
        private readonly FolioChargeabilityGuard $folioGuard,
    ) {}

    public function onPosSaleTransferred(PosSaleTransferredToFolio $event): void
    {
        $sale = $event->sale;
        if ($sale->folio_id === null) {
            // The sale isn't bound to a folio yet — nothing to charge.
            // TransferToFolioAction is responsible for setting folio_id
            // before emitting; if it's missing, the controller caller
            // misordered the calls (or the test fixture is incomplete).
            return;
        }

        // M19-É3 — refuse if the folio cannot accept charges.
        $folio = Folio::find($sale->folio_id);
        if ($folio !== null) {
            $this->folioGuard->assertChargeable($folio);
        }

        foreach ($sale->lines()->get() as $line) {
            $this->postCharge->execute(new PostChargeInput(
                folio_id: $sale->folio_id,
                description: sprintf('POS sale %s — %s', $sale->number, (string) $line->item_name),
                unit_price_cents: (int) round(((float) $line->amount) * 100),
                quantity: 1,
                tax_id: $line->tax_id,
                source: FolioChargeSource::POS,
                source_reference: $sale->number,
                source_refs: ['pos_sale_line_id' => $line->id],
                posted_by_user_id: $event->actorId ?? 'system',
                idempotency_key: sprintf('pos_sale:%s:line:%s', $sale->id, $line->id),
            ));
        }
    }

    public function onRoomServiceOrderCreated(RoomServiceOrderCreated $event): void
    {
        $order = $event->order;
        $folioId = $this->resolveFolioIdForOrder($order);

        if ($folioId === null) {
            // No folio to charge — the order is for a non-resident
            // guest or the reservation has no open folio. We skip
            // rather than fail: the listener must never break the
            // source workflow.
            Log::debug('settlement.folio.skip', [
                'source' => 'room_service_order',
                'order_id' => $order->id,
                'reason' => 'no_open_folio',
            ]);
            return;
        }

        // M20-É5 — refuse if the folio cannot accept charges.
        $folio = Folio::find($folioId);
        if ($folio !== null) {
            $this->folioGuard->assertChargeable($folio);
        }

        foreach ($order->lines()->get() as $line) {
            $this->postCharge->execute(new PostChargeInput(
                folio_id: $folioId,
                description: sprintf('Room service — %s', (string) $line->item_name),
                unit_price_cents: (int) round(((float) $line->amount) * 100),
                quantity: (int) $line->quantity,
                tax_id: $line->tax_id ?? null,
                source: FolioChargeSource::ROOM_SERVICE,
                source_reference: $order->reference,
                source_refs: ['service_order_id' => $order->id],
                posted_by_user_id: $order->created_by_user_id ?? 'system',
                idempotency_key: sprintf('room_service:%s:line:%s', $order->id, $line->id),
            ));
        }
    }

    public function onMinibarConsumptionDeclared(MinibarConsumptionDeclared $event): void
    {
        $consumption = $event->consumption;
        $folioId = $this->resolveFolioIdForConsumption($consumption);

        if ($folioId === null) {
            Log::debug('settlement.folio.skip', [
                'source' => 'minibar_consumption',
                'consumption_id' => $consumption->id,
                'reason' => 'no_open_folio',
            ]);
            return;
        }

        // M19-É3 — refuse if the folio cannot accept charges.
        $folio = Folio::find($folioId);
        if ($folio !== null) {
            $this->folioGuard->assertChargeable($folio);
        }

        foreach ($consumption->lines()->get() as $line) {
            $this->postCharge->execute(new PostChargeInput(
                folio_id: $folioId,
                description: sprintf('Minibar — %s', (string) $line->product_name),
                unit_price_cents: (int) round(((float) $line->unit_price) * 100),
                quantity: (int) $line->quantity,
                tax_id: null,
                source: FolioChargeSource::MINIBAR,
                source_reference: $consumption->id,
                source_refs: ['minibar_consumption_id' => $consumption->id],
                posted_by_user_id: $consumption->declared_by_user_id ?? 'system',
                idempotency_key: sprintf('minibar:%s:line:%s', $consumption->id, $line->id),
            ));
        }
    }

    /**
     * Resolve the open folio for a room-service order. Two paths:
     *   - explicit `folio_id` on the order (the controller set it),
     *   - the reservation's first OPEN folio.
     */
    private function resolveFolioIdForOrder(\App\Domain\Services\Models\ServiceOrder $order): ?string
    {
        if ($order->folio_id !== null) {
            return $order->folio_id;
        }
        if ($order->reservation_id === null) {
            return null;
        }

        return Reservation::query()
            ->whereKey($order->reservation_id)
            ->with('folios')
            ->first()
            ?->folios
            ->where('status', \App\Domain\Folio\Enums\FolioStatus::OPEN->value)
            ->first()
            ?->id;
    }

    private function resolveFolioIdForConsumption(\App\Domain\Services\Models\MinibarConsumption $consumption): ?string
    {
        if ($consumption->folio_id !== null) {
            return $consumption->folio_id;
        }
        if ($consumption->reservation_id === null) {
            return null;
        }

        return Reservation::query()
            ->whereKey($consumption->reservation_id)
            ->with('folios')
            ->first()
            ?->folios
            ->where('status', \App\Domain\Folio\Enums\FolioStatus::OPEN->value)
            ->first()
            ?->id;
    }
}
