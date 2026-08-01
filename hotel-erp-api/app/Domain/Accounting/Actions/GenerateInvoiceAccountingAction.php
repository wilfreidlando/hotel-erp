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

            $totalTtc = (int) $invoice->total_amount;
            $totalHt = (int) ($totalTtc - (int) $invoice->tax_amount);
            $totalTva = (int) $invoice->tax_amount;
            if ($totalTtc <= 0) {
                return null;
            }

            // Find or auto-create the standard PCG accounts.
            $this->ensureAccount($invoice->establishment_id, '411', 'Clients');
            $this->ensureAccount($invoice->establishment_id, '706', 'Ventes de marchandises');
            $this->ensureAccount($invoice->establishment_id, '4457', 'TVA collectée');

            return $this->post->execute([
                'establishment_id' => $invoice->establishment_id,
                'journal_code' => 'VE',
                'fiscal_year' => (int) $invoice->issued_at?->format('Y') ?? (int) now()->format('Y'),
                'fiscal_month' => (int) $invoice->issued_at?->format('n') ?? (int) now()->format('n'),
                'entry_date' => $invoice->issued_at?->toDateString() ?? now()->toDateString(),
                'document_ref' => $invoice->number,
                'lines' => [
                    [
                        'account_code' => '411',
                        'debit_cents' => $totalTtc,
                        'label' => sprintf('Client %s', $invoice->customer_name ?? $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '706',
                        'credit_cents' => $totalHt,
                        'label' => sprintf('Vente %s', $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '4457',
                        'credit_cents' => $totalTva,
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