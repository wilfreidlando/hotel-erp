<?php

declare(strict_types=1);

namespace App\Listeners\Billing;

use App\Domain\Billing\Events\PaymentRecorded;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\Receivable;

/**
 * ADR-0063 — quand un règlement fait tomber le solde d'une facture à
 * zéro, toute créance ouverte (`IN_COLLECTION`/`ESCALATED`) rattachée
 * passe `SETTLED` et le compte débiteur voit son solde recalculé.
 * Synchrone (pas de `ShouldQueue`) — l'écriture reste dans la même
 * transaction que le règlement qui la déclenche, pas un fait à part.
 */
final class SettleReceivableOnPaymentRecorded
{
    public function handle(PaymentRecorded $event): void
    {
        $invoiceId = $event->payment->invoice_id;
        if ($invoiceId === null) {
            return;
        }

        /** @var Invoice|null $invoice */
        $invoice = Invoice::query()->find($invoiceId);
        if ($invoice === null || (float) $invoice->balance > 0.0) {
            return;
        }

        Receivable::query()
            ->where('invoice_id', $invoiceId)
            ->whereIn('status', [Receivable::STATUS_IN_COLLECTION, Receivable::STATUS_ESCALATED])
            ->update(['status' => Receivable::STATUS_SETTLED]);

        if ($invoice->city_ledger_account_id !== null) {
            /** @var CityLedgerAccount|null $account */
            $account = CityLedgerAccount::query()->find($invoice->city_ledger_account_id);
            $account?->recomputeBalance();
        }
    }
}
