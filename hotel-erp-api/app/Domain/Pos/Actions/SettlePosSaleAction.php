<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Pos\Actions\Inputs\SettlePosSaleInput;
use App\Domain\Pos\Events\PosSaleSettled;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Support\BaseAction;

/**
 * Settle a POS sale — records one or more payments and frees the table.
 *
 * Two settlement paths:
 *   1. ROOM_CHARGE: each payment goes to the linked folio via
 *      RecordPaymentAction (one payment per folio_id).
 *   2. DIRECT / WALK_IN: each payment goes to the cash session.
 *
 * Idempotency (ADR-0049): re-settling with the same top-level
 * `idempotency_key` on an already-settled sale returns it unchanged.
 * Re-settling without a matching key throws — a real conflict, never
 * silently absorbed.
 */
final class SettlePosSaleAction extends BaseAction
{
    public function __construct(
        private readonly RecordPaymentAction $recordPayment,
    ) {}

    public function execute(SettlePosSaleInput $input, string $actorUserId): PosSale
    {
        return $this->transaction(function () use ($input, $actorUserId): PosSale {
            /** @var PosSale $sale */
            $sale = PosSale::findOrFail($input->sale_id);
            if ($sale->isSettled()) {
                // Chantier 5, Lot 4 (ADR-0049) — une remontée rejouée
                // après coupure sur un règlement déjà appliqué par la
                // même tentative n'est pas un second échec : la vente
                // est dans l'état attendu. Un rejeu portant une autre
                // clé (ou aucune) reste un vrai rejet — on ne devine
                // jamais qu'une tentative différente visait le même
                // règlement.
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

            // Compute the total paid (server-authoritative).
            $paid = 0.0;
            foreach ($input->payments as $p) {
                $paid += $p['amount'];
            }
            $sale->update([
                'paid_amount' => (float) $sale->paid_amount + $paid,
            ]);
            $sale->refresh();

            // M4 fix — Snapshot `cost_of_goods_sold` on every line
            // SYNCHRONOUSLY here, so margin reports stay accurate
            // even before the async listener runs. We pull the
            // cost from the linked stock_item (or fall back to 0).
            $sale->load('lines.item');
            foreach ($sale->lines as $line) {
                $cost = 0.0;
                if ($line->item !== null && $line->item->stock_item_id !== null) {
                    $stockItem = StockItem::find($line->item->stock_item_id);
                    if ($stockItem !== null) {
                        $cost = (float) $stockItem->cost_price;
                    }
                }
                $line->update([
                    'cost_of_goods_sold' => round($cost * (float) $line->quantity, 4),
                ]);
            }

            $sale->recomputeTotals();

            // Free the table if applicable.
            if ($sale->table_id !== null) {
                /** @var PosTable $table */
                $table = PosTable::find($sale->table_id);
                if ($table !== null && $table->status === PosTable::STATUS_OCCUPIED) {
                    $table->markDirty(); // requires housekeeping reset before re-use
                }
            }

            // Post payments according to channel.
            foreach ($input->payments as $p) {
                if ($sale->channel === PosSale::CHANNEL_ROOM_CHARGE && $sale->folio_id !== null) {
                    $this->recordPayment->execute(new CreatePaymentInput(
                        establishment_id: $sale->establishment_id,
                        method: $p['method'],
                        amount: number_format($p['amount'], 2, '.', ''),
                        currency: $sale->currency,
                        folio_id: $sale->folio_id,
                        invoice_id: null,
                        provider_reference: $p['provider_reference'] ?? null,
                        idempotency_key: $p['idempotency_key'] ?? null,
                    ));
                }
                // DIRECT / WALK_IN: no folio, no invoice — settled
                // straight into the cash session (M31 liaison). `kind`
                // must be STANDALONE_CASH: RecordPaymentAction rejects
                // a payment with neither folio_id nor invoice_id
                // otherwise (chantier 5, Lot 4 — cette branche levait
                // systématiquement une InvalidArgumentException avant
                // ce correctif, aucun test ne l'exerçait jusqu'ici).
                else {
                    $this->recordPayment->execute(new CreatePaymentInput(
                        establishment_id: $sale->establishment_id,
                        method: $p['method'],
                        amount: number_format($p['amount'], 2, '.', ''),
                        currency: $sale->currency,
                        folio_id: null,
                        invoice_id: null,
                        kind: 'STANDALONE_CASH',
                        provider_reference: $p['provider_reference'] ?? null,
                        idempotency_key: $p['idempotency_key'] ?? null,
                    ));
                }
            }

            $sale->update([
                'status' => PosSale::STATUS_PAID,
                'closed_at' => now(),
                'settle_idempotency_key' => $input->idempotency_key,
            ]);

            $this->emit(new PosSaleSettled($sale, $actorUserId));

            return $sale->fresh();
        });
    }
}
