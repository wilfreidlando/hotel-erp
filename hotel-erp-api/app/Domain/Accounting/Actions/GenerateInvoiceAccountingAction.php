<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Enums\JournalType;
use App\Domain\Support\BaseAction;
use App\Domain\Billing\Events\InvoiceIssued;

/**
 * M32 — auto-posting from InvoiceIssued (Sprint C4.3).
 *
 * Per the French PCG:
 *   - debit  411 (Clients)                total_ttc
 *   - credit 706 (Ventes de marchandises)  total_ht
 *   - credit 4457 (TVA collectée)          total_tva
 *
 * Idempotent on (invoice.id, source_module='M30_BILLING'): we look
 * up existing entries and return them without re-posting.
 *
 * HOTFIX-CHECKLIST Sprint HF1 T12:
 *   - Reads real Invoice fields (`total`, `subtotal`, `tax_total`)
 *     instead of the non-existent `total_amount` / `tax_amount`.
 *   - Converts decimal amounts to integer cents before posting to the
 *     double-entry ledger (`decimal_cents = amount * 100`).
 *   - Guards against issued_at being null on freshly-created
 *     invoices by falling back to now().
 */
final class GenerateInvoiceAccountingAction extends BaseAction
{
    public function __construct(
        private readonly PostAccountingEntryAction $post,
    ) {}

    public function execute(InvoiceIssued $event): ?array
    {
        return $this->transaction(function () use ($event): ?array {
            $invoice = $event->invoice;

            // Idempotency: skip if we already posted this invoice.
            $exists = \App\Domain\Accounting\Models\AccountingEntry::query()
                ->where('establishment_id', $invoice->establishment_id)
                ->where('source_module', 'M30_BILLING')
                ->where('source_id', $invoice->id)
                ->exists();
            if ($exists) {
                return null;
            }

            // HF1 T12: read real Invoice fields, convert to integer cents.
            $totalTtcCents = (int) round(((float) $invoice->total) * 100);
            $totalHtCents = (int) round(((float) $invoice->subtotal) * 100);
            $totalTvaCents = (int) round(((float) $invoice->tax_total) * 100);

            if ($totalTtcCents <= 0) {
                return null;
            }

            // Reconciliation check: HT + TVA must equal TTC. If the
            // snapshot is inconsistent (e.g. legacy invoice with
            // tax_amount field), recompute TVA from the diff.
            if ($totalHtCents + $totalTvaCents !== $totalTtcCents) {
                $totalTvaCents = $totalTtcCents - $totalHtCents;
            }

            // Find or auto-create the standard PCG accounts.
            $this->ensureAccount($invoice->establishment_id, '411', 'Clients');
            $this->ensureAccount($invoice->establishment_id, '706', 'Ventes de marchandises');
            $this->ensureAccount($invoice->establishment_id, '4457', 'TVA collectée');

            $issuedAt = $invoice->issued_at ?? now();

            return $this->post->execute([
                'establishment_id' => $invoice->establishment_id,
                'journal_code' => JournalType::SALES->value,
                'fiscal_year' => (int) $issuedAt->format('Y'),
                'fiscal_month' => (int) $issuedAt->format('n'),
                'entry_date' => $issuedAt->toDateString(),
                'document_ref' => $invoice->number,
                'lines' => [
                    [
                        'account_code' => '411',
                        'debit_cents' => $totalTtcCents,
                        'label' => sprintf('Client %s', $invoice->customer_name ?? $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '706',
                        'credit_cents' => $totalHtCents,
                        'label' => sprintf('Vente %s', $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '4457',
                        'credit_cents' => $totalTvaCents,
                        'label' => sprintf('TVA collectée %s', $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                ],
            ]);
        });
    }

    private function ensureAccount(string $establishmentId, string $code, string $label): void
    {
        \App\Domain\Accounting\Models\ChartOfAccount::query()
            ->where('establishment_id', $establishmentId)
            ->where('code', $code)
            ->firstOrCreate([
                'establishment_id' => $establishmentId,
                'code' => $code,
                'label' => $label,
                'type' => \App\Domain\Accounting\Enums\AccountType::fromPcgPrefix($code)->value,
            ]);
    }
}