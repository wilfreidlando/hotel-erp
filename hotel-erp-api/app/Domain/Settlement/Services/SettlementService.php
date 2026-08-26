<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Services;

use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Models\Payment;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Actions\PostPaymentAction;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Services\FolioChargeabilityGuard;
use App\Domain\Settlement\Exceptions\UnresolvedSettlementTargetException;
use App\Domain\Settlement\ValueObjects\PaymentLine;
use App\Domain\Settlement\ValueObjects\SettlementChannel;
use App\Domain\Settlement\ValueObjects\SettlementContext;
use App\Domain\Settlement\ValueObjects\SettlementSource;
use App\Domain\Support\BaseAction;

/**
 * Single entry point for any money-movement coming out of an
 * exploitation module (POS sale, Room Service order, Minibar
 * consumption). ADR-0062.
 *
 * Three sources converge here, three channels branch out:
 *
 *   - source: POS_SALE       | ROOM_SERVICE | MINIBAR
 *   - channel: ROOM_CHARGE   | DIRECT       | WALK_IN
 *
 * `ROOM_CHARGE` writes to the linked folio in **two** steps — first
 * the ledger (`RecordPaymentAction` writes `payments`), then the folio
 * linkage (`PostPaymentAction` creates the `FolioPayment` junction and
 * updates `folios.balance_cents`). Closing F1 (the bug where POS ROOM_CHARGE
 * never decremented the folio balance).
 *
 * `DIRECT` / `WALK_IN` write to the cash session ledger
 * (`Payment.kind = STANDALONE_CASH`) — used by the Z-report to
 * reconstruct session totals.
 *
 * Invariants enforced before any money is written:
 *
 *   1. **Currency** — resolved through `Currency::resolveFor()` with a
 *      reject branch when the code is not a recognised ISO 4217. D-080
 *      §"Devise" — no hardcoded `'EUR'` default.
 *   2. **Payment method** — `PaymentMethodRule::assertActive()` reads
 *      `payment_methods.is_active` for the establishment. M6-É9 fix —
 *      the FormRequest's hardcoded enum was the bug; this rule is the
 *      real source of truth.
 *   3. **Rounding** (D-032, M6-C2) — `Currency::roundTotal()` snaps the
 *      payment amount to the nearest multiple of `rounding_increment`
 *      (25 XAF by default). The `adjustment` cents are accumulated on
 *      the parent aggregate (`pos_sales.rounding_adjustment_cents`,
 *      `service_orders.rounding_adjustment_cents`,
 *      `minibar_consumptions.rounding_adjustment_cents`,
 *      `cash_sessions.rounding_adjustment_cents`). The explicit line
 *      ensures `payment.amount = total + rounding_adjustment` holds.
 *
 * Idempotency (ADR-0049): callers pass `idempotency_key` on
 * `SettlementContext` (top-level) and on each `PaymentLine` (per
 * payment). Replays with matching keys return the existing `Payment`
 * without writing anything new.
 */
final class SettlementService extends BaseAction
{
    public function __construct(
        private readonly RecordPaymentAction $recordPayment,
        private readonly PostPaymentAction $postPayment,
        private readonly PaymentMethodRule $paymentMethodRule,
        private readonly FolioChargeabilityGuard $folioGuard,
    ) {}

    /**
     * Settle a single payment against a settlement target.
     *
     * Returns the persisted `Payment`. Higher-level callers (POS,
     * Room Service, Minibar) iterate over their `payments[]` input
     * and call this method per payment.
     */
    public function settle(SettlementContext $ctx, PaymentLine $line): Payment
    {
        $payment = $this->transaction(function () use ($ctx, $line): Payment {
            // 1. Resolve the establishment's currency via M6.
            //
            //    a) Persisted row in `currencies` — use it.
            //    b) No row, but `Currency::resolveFor()` returns a
            //       transitory instance whose `rounding_increment` is
            //       not the silent `0.01` default — accept it (the
            //       establishment's ISO code maps to a recognised
            //       currency: XAF, XOF, JPY, KRW).
            //    c) Silent fallback to `0.01` rounding — reject. This
            //       is the M6-C1 / D-080 guarantee: no invented currency.
            $currencyModel = Currency::query()
                ->where('establishment_id', $ctx->establishmentId)
                ->where('code', $ctx->currency)
                ->first();

            if ($currencyModel === null) {
                $currencyModel = Currency::resolveFor($ctx->establishmentId, $ctx->currency);
                $isDefaultFallback = $currencyModel->rounding_increment === null
                    && abs($currencyModel->effectiveRoundingIncrement() - 0.01) < 1e-9;
                if (! $currencyModel->exists && $isDefaultFallback) {
                    throw UnresolvedSettlementTargetException::forFolio(
                        $ctx->folioId ?? 'n/a',
                        "currency '{$ctx->currency}' is not configured for establishment {$ctx->establishmentId}"
                    );
                }
            }

            // 2. Validate the payment method against M6.
            $this->paymentMethodRule->assertActive(
                $ctx->establishmentId,
                $line->method,
            );

            // 3. D-032 rounding — `roundTotal()` returns the rounded
            //    amount and the cents-of-adjustment that must be
            //    accumulated on the parent aggregate so the audit
            //    trail reconciles `payment.amount = total + adjustment`.
            $rounding = $currencyModel->roundTotal($line->amount);
            $roundedAmount = $rounding['rounded'];
            $adjustmentCents = (int) round($rounding['adjustment'] * 100);

            // 4. Determine the kind — STANDALONE_CASH for direct cash,
            //    null for ROOM_CHARGE (which has a folio and gets
            //    PostPaymentAction called afterwards).
            $kind = $this->resolveKind($ctx);

            // 5. Persist the ledger row.
            $payment = $this->recordPayment->execute(new CreatePaymentInput(
                establishment_id: $ctx->establishmentId,
                method: $line->method,
                amount: number_format($roundedAmount, 2, '.', ''),
                currency: $ctx->currency,
                folio_id: $ctx->channel === SettlementChannel::ROOM_CHARGE ? $ctx->folioId : null,
                invoice_id: null,
                kind: $kind ?? 'STANDALONE_CASH',
                provider_reference: $line->providerReference,
                idempotency_key: $line->idempotencyKey ?? $ctx->idempotencyKey,
                card_brand: $line->cardBrand,
                card_last4: $line->cardLast4,
                notes: $line->notes,
            ));

            // 6. If ROOM_CHARGE, link the Payment to the folio and
            //    update `folios.balance_cents` via PostPaymentAction.
            //    Closes F1 — the bug where POS room-charge never
            //    decremented the folio balance.
            if ($ctx->channel === SettlementChannel::ROOM_CHARGE && $ctx->folioId !== null) {
                // M19-É3 / M20-É5 — refuse if the folio is not in a
                // chargeable state (closed, missing reservation, no
                // active guarantee). The guard throws
                // FolioNotChargeableException → HTTP 422.
                $folio = Folio::find($ctx->folioId);
                if ($folio !== null) {
                    $this->folioGuard->assertChargeable($folio);
                }

                $this->postPayment->execute(new PostPaymentInput(
                    folio_id: $ctx->folioId,
                    payment_id: $payment->id,
                    amount_cents: (int) round(((float) $payment->amount) * 100),
                    currency: $payment->currency,
                    posted_by_user_id: $ctx->actorUserId,
                ));
            }

            // 7. Accumulate the rounding adjustment on the parent
            //    aggregate so reconciliation holds at the line level.
            $this->accumulateRoundingAdjustment($ctx, $adjustmentCents);

            return $payment;
        });

        assert($payment instanceof Payment);

        return $payment;
    }

    private function resolveKind(SettlementContext $ctx): ?string
    {
        return $ctx->channel === SettlementChannel::ROOM_CHARGE
            ? null
            : 'STANDALONE_CASH';
    }

    /**
     * Apply the rounding adjustment to the parent aggregate. The
     * aggregate is selected from the `SettlementSource` enum.
     */
    private function accumulateRoundingAdjustment(SettlementContext $ctx, int $adjustmentCents): void
    {
        if ($adjustmentCents === 0) {
            return;
        }

        $model = match ($ctx->source) {
            SettlementSource::POS_SALE => \App\Domain\Pos\Models\PosSale::find($ctx->sourceId),
            SettlementSource::ROOM_SERVICE => \App\Domain\Services\Models\ServiceOrder::find($ctx->sourceId),
            SettlementSource::MINIBAR => \App\Domain\Services\Models\MinibarConsumption::find($ctx->sourceId),
        };

        if ($model === null) {
            return;
        }

        $model->increment('rounding_adjustment_cents', $adjustmentCents);
    }

    /**
     * Map a settlement source to its corresponding domain event class.
     * Exposed so callers (`SettlePosSaleAction`, future
     * `SettleRoomServiceOrderAction`, `SettleMinibarConsumptionAction`)
     * emit the right event for downstream Inventory/Accounting listeners.
     */
    public function eventClassFor(SettlementSource $source): string
    {
        return match ($source) {
            SettlementSource::POS_SALE => \App\Domain\Pos\Events\PosSaleSettled::class,
            SettlementSource::ROOM_SERVICE => \App\Domain\Services\Events\RoomServiceOrderSettled::class,
            SettlementSource::MINIBAR => \App\Domain\Services\Events\MinibarConsumptionSettled::class,
        };
    }

    /**
     * Round the change due to the customer at D-032 (XAF → multiple of 25).
     * Returns:
     *   - `rounded_total`: the price the customer effectively pays
     *     (already-rounded total).
     *   - `change`: the monetary change due to the customer.
     *   - `adjustment_cents`: the cents-of-rounding adjustment that
     *     must be carried on the parent aggregate.
     *
     * Used by the cash session close to give the caissier a rounded
     * change due. For XAF, the customer pays 7 225 XAF for a 7 223 XAF
     * sale and receives 275 XAF (not 280) back.
     */
    public function roundChange(float $exactTotal, float $amountTendered, string $establishmentId, string $currencyCode): array
    {
        $currencyModel = Currency::resolveFor($establishmentId, $currencyCode);
        $rounding = $currencyModel->roundTotal($exactTotal);
        $roundedTotal = $rounding['rounded'];
        $adjustmentCents = (int) round($rounding['adjustment'] * 100);
        $change = round($amountTendered - $roundedTotal, 2);

        return [
            'rounded_total' => $roundedTotal,
            'change' => $change,
            'adjustment_cents' => $adjustmentCents,
        ];
    }
}
