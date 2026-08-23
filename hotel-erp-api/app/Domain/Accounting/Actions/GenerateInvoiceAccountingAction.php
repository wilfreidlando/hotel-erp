<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Enums\JournalType;
use App\Domain\Support\BaseAction;
use App\Domain\Billing\Events\InvoiceIssued;

/**
 * M32 — auto-posting from InvoiceIssued (Sprint C4.3).
 *
 * Per the French PCG (codes match `database/seeders/ChartOfAccountsSeeder.php`,
 * the only chart of accounts actually provisioned per establishment):
 *   - debit  411000 (Clients)                total_ttc
 *   - credit 706000 (Ventes de marchandises)  total_ht
 *   - credit 445700 (TVA collectée)           total_tva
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
 *
 * Chantier 10 (23 août 2026) — trouvé en vérifiant : cette Action
 * n'avait jamais fonctionné une seule fois.
 *  1. `App\Domain\Accounting\Models\AccountingEntry` n'existait pas
 *     comme classe (référencée partout, définie nulle part) — fatal
 *     "Class not found" dès la première ligne de la vérification
 *     d'idempotence. Créée dans ce lot, aucune colonne inventée
 *     (calquée sur la migration `2026_07_31_000017_create_journal_and_entries`).
 *  2. `journal_code: JournalType::SALES->value` valait `'SALES'` —
 *     mais `AccountingJournalSeeder` peuple le journal des ventes
 *     sous le code `'VE'`. `PostAccountingEntryAction` cherche un
 *     journal par `code` exact : `'SALES'` ne correspond jamais à
 *     rien, `RuntimeException("Journal 'SALES' not configured.")`
 *     systématique une fois le défaut n°1 corrigé.
 *  3. Les comptes visés (`411`, `706`, `4457`) ne correspondent pas
 *     aux comptes réellement semés par `ChartOfAccountsSeeder`
 *     (`411000`, `706000`, `445700`) — `ensureAccount()` masquait le
 *     symptôme en créant silencieusement un second jeu de comptes à
 *     4 chiffres, coexistant avec le vrai plan comptable de
 *     l'établissement plutôt que de l'utiliser. Corrigé pour cibler
 *     les codes réellement semés.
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

            // Find or auto-create the standard PCG accounts — codes
            // match ChartOfAccountsSeeder exactly (see class docblock).
            $this->ensureAccount($invoice->establishment_id, '411000', 'Clients');
            $this->ensureAccount($invoice->establishment_id, '706000', 'Ventes de marchandises');
            $this->ensureAccount($invoice->establishment_id, '445700', 'État — TVA collectée');

            $issuedAt = $invoice->issued_at ?? now();

            return $this->post->execute([
                'establishment_id' => $invoice->establishment_id,
                'journal_code' => 'VE',
                'fiscal_year' => (int) $issuedAt->format('Y'),
                'fiscal_month' => (int) $issuedAt->format('n'),
                'entry_date' => $issuedAt->toDateString(),
                'document_ref' => $invoice->number,
                'lines' => [
                    [
                        'account_code' => '411000',
                        'debit_cents' => $totalTtcCents,
                        'label' => sprintf('Client %s', $invoice->customer_name ?? $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '706000',
                        'credit_cents' => $totalHtCents,
                        'label' => sprintf('Vente %s', $invoice->number),
                        'source_module' => 'M30_BILLING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '445700',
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