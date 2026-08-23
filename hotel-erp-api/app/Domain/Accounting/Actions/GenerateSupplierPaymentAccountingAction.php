<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Models\AccountingEntry;
use App\Domain\Accounting\Models\ChartOfAccount;
use App\Domain\Purchasing\Events\SupplierInvoicePaid;
use App\Domain\Support\BaseAction;

/**
 * M33-13 : « Le règlement génère une écriture comptable. »
 *
 * Chantier 10 (23 août 2026) — ferme le volet « règlement » de
 * M33-É2/X3. Mirrors {@see GenerateInvoiceAccountingAction} exactly —
 * même patron d'idempotence, mêmes comptes PCG déjà semés par
 * `ChartOfAccountsSeeder`, aucun compte ni taux inventé.
 *
 * Per le PCG :
 *   - debit  401000 (Fournisseurs)  total  — solde la dette
 *   - credit 512000 (Banque)        total  — sortie de trésorerie
 *
 * `SupplierInvoice` ne porte aucun champ de moyen de paiement — un
 * règlement fournisseur B2B est réputé bancaire par défaut (convention
 * PCG standard, pas un taux ni une règle fiscale). Si un futur écran
 * capture un moyen de paiement réel (espèces, chèque), cette Action
 * devra choisir le compte de contrepartie en conséquence — signalé,
 * non construit ici faute de champ source.
 */
final class GenerateSupplierPaymentAccountingAction extends BaseAction
{
    public function __construct(
        private readonly PostAccountingEntryAction $post,
    ) {}

    public function execute(SupplierInvoicePaid $event): ?array
    {
        return $this->transaction(function () use ($event): ?array {
            $invoice = $event->invoice;

            $exists = AccountingEntry::query()
                ->where('establishment_id', $invoice->establishment_id)
                ->where('source_module', 'M33_PURCHASING')
                ->where('source_id', $invoice->id)
                ->exists();
            if ($exists) {
                return null;
            }

            $totalCents = (int) round(((float) $invoice->total) * 100);
            if ($totalCents <= 0) {
                return null;
            }

            $this->ensureAccount($invoice->establishment_id, '401000', 'Fournisseurs');
            $this->ensureAccount($invoice->establishment_id, '512000', 'Banque');

            $paidAt = $invoice->paid_at ?? now();

            return $this->post->execute([
                'establishment_id' => $invoice->establishment_id,
                'journal_code' => 'AC',
                'fiscal_year' => (int) $paidAt->format('Y'),
                'fiscal_month' => (int) $paidAt->format('n'),
                'entry_date' => $paidAt->toDateString(),
                'document_ref' => $invoice->invoice_number,
                'lines' => [
                    [
                        'account_code' => '401000',
                        'debit_cents' => $totalCents,
                        'label' => sprintf('Règlement facture fournisseur %s', $invoice->invoice_number),
                        'source_module' => 'M33_PURCHASING',
                        'source_id' => $invoice->id,
                    ],
                    [
                        'account_code' => '512000',
                        'credit_cents' => $totalCents,
                        'label' => sprintf('Sortie banque — facture %s', $invoice->invoice_number),
                        'source_module' => 'M33_PURCHASING',
                        'source_id' => $invoice->id,
                    ],
                ],
            ]);
        });
    }

    private function ensureAccount(string $establishmentId, string $code, string $label): void
    {
        ChartOfAccount::query()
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
