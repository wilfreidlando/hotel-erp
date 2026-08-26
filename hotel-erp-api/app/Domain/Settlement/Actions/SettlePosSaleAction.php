<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Actions;

use App\Domain\Pos\Actions\Inputs\SettlePosSaleInput;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Settlement\Services\SettlementService;
use App\Domain\Settlement\ValueObjects\PaymentLine;
use App\Domain\Settlement\ValueObjects\SettlementChannel;
use App\Domain\Settlement\ValueObjects\SettlementContext;
use App\Domain\Settlement\ValueObjects\SettlementSource;

/**
 * Settle a POS sale — relocated to the Settlement domain as part of
 * ADR-0062. For PR #1.1 (skeleton), this action delegates the money
 * move to `SettlementService::settle()` for each payment, then emits
 * the legacy `PosSaleSettled` event so existing listeners
 * (`DecrementStockFromPosSaleListener`) keep firing without change.
 *
 * What PR #1.1 wires (compared to the old `SettlePosSaleAction`):
 *
 *   1. **Currency resolution** is now via `SettlementService` →
 *      `Currency::resolveFor()` — no more hardcoded `'EUR'` fallback.
 *   2. **Payment method validation** is now via
 *      `PaymentMethodRule::assertActive()` — M6-É9 is closed for the
 *      POS settle path (D-080 §"Méthodes de paiement"). The FormRequest
 *      still validates the shape; this rule validates the business
 *      availability.
 *
 * What PR #1.2 will add:
 *
 *   - `PostPaymentAction` invocation for `ROOM_CHARGE` so
 *     `folios.balance_cents` is decremented (closes F1).
 *   - D-032 rounding via `Currency::roundTotal()`.
 *
 * Idempotency (ADR-0049): re-settling with the same top-level
 * `idempotency_key` on an already-settled sale returns it unchanged.
 * Re-settling without a matching key throws — a real conflict, never
 * silently absorbed.
 */
final class SettlePosSaleAction
{
    public function __construct(
        private readonly SettlementService $settlementService,
    ) {}

    public function execute(SettlePosSaleInput $input, string $actorUserId): PosSale
    {
        /** @var PosSale $sale */
        $sale = PosSale::findOrFail($input->sale_id);

        if ($sale->isSettled()) {
            // ADR-0049 — replay safety.
            if ($input->idempotency_key !== null
                && $sale->settle_idempotency_key === $input->idempotency_key) {
                return $sale;
            }
            throw new \RuntimeException(
                "Sale {$sale->number} is already settled.",
            );
        }
        if (! $sale->isOpen()) {
            throw new \RuntimeException(
                "Cannot settle a non-open sale (current status: {$sale->status}).",
            );
        }

        // Build the SettlementContext once — `currency` is the
        // snapshot carried on the sale, resolved through Currency.
        $ctx = new SettlementContext(
            source: SettlementSource::POS_SALE,
            sourceId: $sale->id,
            establishmentId: $sale->establishment_id,
            channel: SettlementChannel::from($sale->channel),
            currency: $sale->currency,
            folioId: $sale->channel === PosSale::CHANNEL_ROOM_CHARGE ? $sale->folio_id : null,
            cashSessionId: null,
            idempotencyKey: $input->idempotency_key,
            actorUserId: $actorUserId,
        );

        // Each payment in the input becomes a SettlementService call.
        // PR #1.1: the settlement writes the Payment row only. The
        // sale's paid_amount / status / closed_at are still updated
        // here, exactly as before, to keep the existing public surface
        // for the rest of the system (controllers, tests, audit).
        foreach ($input->payments as $p) {
            $this->settlementService->settle(
                $ctx,
                new PaymentLine(
                    method: $p['method'],
                    amount: (float) $p['amount'],
                    idempotencyKey: $p['idempotency_key'] ?? null,
                    providerReference: $p['provider_reference'] ?? null,
                    cardBrand: $p['card_brand'] ?? null,
                    cardLast4: $p['card_last4'] ?? null,
                    notes: $p['notes'] ?? null,
                ),
            );
        }

        // Mark the sale as paid (mirrors the legacy behaviour).
        $paid = array_sum(array_column($input->payments, 'amount'));
        $sale->update([
            'paid_amount' => (float) $sale->paid_amount + $paid,
        ]);
        $sale->refresh();
        $sale->recomputeTotals();

        if ($sale->table_id !== null) {
            \App\Domain\Pos\Models\PosTable::where('id', $sale->table_id)
                ->where('status', \App\Domain\Pos\Models\PosTable::STATUS_OCCUPIED)
                ->update(['status' => \App\Domain\Pos\Models\PosTable::STATUS_DIRTY]);
        }

        $sale->update([
            'status' => PosSale::STATUS_PAID,
            'closed_at' => now(),
            'settle_idempotency_key' => $input->idempotency_key,
        ]);

        $sale->refresh();

        // Emit the legacy event — Inventory listener still consumes it.
        event(new \App\Domain\Pos\Events\PosSaleSettled($sale, $actorUserId));

        return $sale;
    }
}
