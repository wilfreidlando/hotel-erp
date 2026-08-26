<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Events\PaymentRecorded;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\Payment;
use App\Domain\Support\BaseAction;

/**
 * Record a payment against a folio or an invoice.
 *
 * This is the only entry point for the entire money-movement ledger.
 * Whether you're taking a deposit at booking, settling a check-out
 * invoice, or refunding a credit note — it goes through here.
 *
 * Idempotency: if `idempotency_key` is provided and a Payment with
 * the same key already exists, the existing one is returned without
 * creating a duplicate.
 *
 * Partial payments: when an invoice is settled partially,
 * `Invoice.balance` stays positive and `Invoice.status` becomes
 * `partially_paid`. The customer can come back and settle the
 * remainder later.
 */
final class RecordPaymentAction extends BaseAction
{
    public function execute(CreatePaymentInput $input): Payment
    {
        return $this->transaction(function () use ($input): Payment {
            // Chantier 5, Lot 3 (ADR-0049) — corrige une fausse
            // idempotence : la clé était comparée à `provider_reference`,
            // une colonne sans contrainte unique en base (référence de
            // passerelle de paiement, jamais conçue pour dédupliquer).
            // Une course concurrente pouvait créer deux paiements pour
            // la même intention. `idempotency_key` porte désormais sa
            // propre colonne, contrainte unique.
            if ($input->idempotency_key !== null) {
                $existing = Payment::query()
                    ->where('establishment_id', $input->establishment_id)
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            // Target check: at least one of (folio_id, invoice_id) is
            // required UNLESS `kind === STANDALONE_CASH` (direct sale
            // settled in cash without a folio — HOTFIX-CHECKLIST.md#c3.1)
            // — ou `REFUND` d'un paiement qui était lui-même sans cible
            // (Chantier 30 : `RefundPaymentAction` refusait de rembourser
            // une vente comptoir autonome, trouvé en le testant réellement
            // — un remboursement hérite légitimement l'absence de cible
            // de l'original qu'il compense).
            $hasFolio = $input->folio_id !== null;
            $hasInvoice = $input->invoice_id !== null;
            if ($hasFolio === $hasInvoice) {
                // Both null or both set — the former is allowed only
                // for STANDALONE_CASH (POS direct / walk-in) and REFUND.
                if (! in_array($input->kind, ['STANDALONE_CASH', Payment::KIND_REFUND], true)) {
                    throw new \InvalidArgumentException(
                        'A payment must target exactly one of folio_id or invoice_id '
                        .'(set kind=STANDALONE_CASH to skip both).',
                    );
                }
                // STANDALONE_CASH ou REFUND sans cible — both null attendu.
            }

            $payment = Payment::create([
                'establishment_id' => $input->establishment_id,
                'folio_id' => $input->folio_id,
                'invoice_id' => $input->invoice_id,
                'split_invoice_id' => $input->split_invoice_id,
                'method' => $input->method,
                'status' => Payment::STATUS_CAPTURED,
                'kind' => $input->kind,
                'amount' => $input->amount,
                'currency' => $input->currency,
                'provider_reference' => $input->provider_reference,
                'idempotency_key' => $input->idempotency_key,
                'card_brand' => $input->card_brand,
                'card_last4' => $input->card_last4,
                'received_by_user_id' => $input->received_by_user_id,
                'received_at' => now(),
                'notes' => $input->notes,
            ]);

            // Update invoice totals when applicable.
            if ($hasInvoice) {
                /** @var Invoice $invoice */
                $invoice = Invoice::findOrFail($input->invoice_id);
                $newPaid = (float) $invoice->paid_amount + (float) $input->amount;
                $invoice->update(['paid_amount' => $newPaid]);
                $invoice->refresh();
                $invoice->recomputeTotals();

                if ((float) $invoice->balance === 0.0 && (float) $invoice->total > 0) {
                    $invoice->update([
                        'status' => Invoice::STATUS_PAID,
                        'paid_at' => now(),
                    ]);
                } elseif ($newPaid > 0) {
                    $invoice->update(['status' => Invoice::STATUS_PARTIALLY_PAID]);
                }
            }

            $this->emit(new PaymentRecorded($payment, $payment->establishment_id));

            return $payment;
        });
    }
}
