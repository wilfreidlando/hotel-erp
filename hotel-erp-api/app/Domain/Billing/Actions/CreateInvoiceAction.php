<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreateInvoiceInput;
use App\Domain\Billing\Events\InvoiceCreated;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceLine;
use App\Domain\Billing\Models\InvoiceTax;
use App\Domain\Configuration\Actions\NextDocumentNumberAction;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\DocumentSequence;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Create a formal invoice.
 *
 * Sprint B3 — HOTFIX-CHECKLIST.md#c1: invoice numbering now goes
 * through {@see NextDocumentNumberAction} (Configuration module) so
 * the per-establishment sequence is consistent with quotes, contracts,
 * and credit notes (Vol.1 §Module 6: "Numérotation personnalisable
 * des documents"). We no longer hand-roll a per-year count.
 *
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T4 / CONF-T5:
 *   - Currency is resolved from Currency.is_base for the establishment,
 *     falling back to Establishment.currency, then EUR with a warning.
 *   - Tax code/label is read from the Tax model instead of being
 *     hardcoded to "TVA" — supports all configured Tax codes (VAT,
 *     tourist_tax, service_charge, local).
 *
 * - Generates a sequential per-establishment invoice number via
 *   Configuration.DocumentSequence (Vol.1 §Module 6).
 * - Snapshots line prices, descriptions, taxes at issue time.
 * - Auto-aggregates tax lines by (tax_id, rate, inclusive) for the printable receipt.
 *
 * Lines can be:
 *   1. Auto-pulled from the folio (when `folio_id` + `scope` is given).
 *   2. Manually provided via `lines` (custom invoice).
 */
final class CreateInvoiceAction extends BaseAction
{
    public function __construct(
        private readonly NextDocumentNumberAction $nextNumber,
    ) {}

    public function execute(CreateInvoiceInput $input): Invoice
    {
        return $this->transaction(function () use ($input): Invoice {
            // Sprint B3 — Configuration-driven document sequence.
            // Per Vol.1 §Module 6, the operator can customize the
            // prefix / padding / reset strategy from the back-office.
            // We pass through the input overrides if any (advanced
            // callers — e.g. yearly reset test fixtures).
            $number = $this->nextNumber->execute(
                establishmentId: $input->establishment_id,
                documentType: DocumentSequence::TYPE_INVOICE,
                prefixOverride: $input->number_prefix ?? null,
                paddingOverride: $input->number_padding ?? null,
                resetOverride: $input->number_reset ?? null,
            );

            $currency = $this->resolveCurrency($input->establishment_id, $input->currency ?? null);

            $invoice = Invoice::create([
                'number' => $number,
                'establishment_id' => $input->establishment_id,
                'customer_id' => $input->customer_id,
                'customer_kind' => $input->customer_kind,
                'customer_name' => $input->customer_name,
                'customer_address' => $input->customer_address,
                'customer_tax_id' => $input->customer_tax_id,
                'folio_id' => $input->folio_id,
                'reservation_id' => $input->reservation_id,
                'scope' => $input->scope,
                'currency' => $currency,
                'subtotal' => 0,
                'tax_total' => 0,
                'total' => 0,
                'paid_amount' => 0,
                'balance' => 0,
                'status' => Invoice::STATUS_DRAFT,
                'due_at' => $input->due_at,
                'city_ledger_account_id' => $input->city_ledger_account_id,
                'notes' => $input->notes,
            ]);

            // Chantier 3 — M30-14/M8-16 : le nombre de décimales d'une
            // ligne est une propriété de la devise, jamais la
            // constante 2. Le montant de la ligne elle-même n'est pas
            // arrondi au multiple d'arrondi de la devise (M8-19 —
            // l'arrondi n'intervient que sur le total, jamais au
            // milieu d'un calcul) ; seule sa précision de stockage
            // (nombre de décimales) suit la devise.
            $currencyModel = Currency::resolveFor($input->establishment_id, $currency);

            // Snapshot line items.
            $lines = $this->resolveLines($input, $invoice);
            $sortOrder = 0;
            $taxAggregates = [];
            foreach ($lines as $lineData) {
                $sortOrder++;
                $amount = round(
                    $lineData['unit_price'] * $lineData['quantity'],
                    $currencyModel->decimal_places,
                );
                $taxAmount = round($amount * ($lineData['tax_rate'] ?? 0), $currencyModel->decimal_places);
                InvoiceLine::create([
                    'invoice_id' => $invoice->id,
                    'source' => $lineData['source'] ?? null,
                    'source_id' => $lineData['source_id'] ?? null,
                    'description' => $lineData['description'],
                    'quantity' => $lineData['quantity'],
                    'unit_price' => $lineData['unit_price'],
                    'amount' => $amount,
                    'tax_rate' => $lineData['tax_rate'] ?? 0,
                    'tax_amount' => $taxAmount,
                    // Chantier 10 (23 août 2026) — `invoice_lines` n'a
                    // jamais eu de colonne `tax_id` (seul `invoice_taxes`,
                    // la table d'agrégation ci-dessous, en a une) :
                    // `tax_id` était passé ici sans jamais avoir été
                    // fillable ni même une colonne réelle —
                    // "Add fillable property [tax_id]" à chaque facture
                    // dont une ligne portait une taxe, en pratique
                    // toute facture réelle. Jamais exercé jusqu'à ce
                    // check-out. Retiré : le détail de taxe de la
                    // ligne vit dans `tax_rate`/`tax_amount` ci-dessus,
                    // le rattachement au `Tax` d'origine dans
                    // `InvoiceTax.tax_id` (agrégé plus bas).
                    'tax_breakdown' => null,
                    'service_date' => $lineData['service_date'] ?? null,
                    'sort_order' => $sortOrder,
                ]);

                // Aggregate tax by tax_id (when present) or rate (legacy).
                $taxKey = $lineData['tax_id'] ?? 'rate:'.(string) ($lineData['tax_rate'] ?? 0);
                if ($taxAmount > 0) {
                    $taxAggregates[$taxKey] ??= [
                        'tax_id' => $lineData['tax_id'] ?? null,
                        'tax_rate' => (string) ($lineData['tax_rate'] ?? 0),
                        'base' => 0,
                        'amount' => 0,
                        'inclusive' => (bool) ($lineData['tax_inclusive'] ?? false),
                    ];
                    $taxAggregates[$taxKey]['base'] += $amount;
                    $taxAggregates[$taxKey]['amount'] += $taxAmount;
                }
            }

            // Persist tax aggregate rows — read code/label from Tax model
            // when a tax_id is available (HF1ter CONF-T5).
            foreach ($taxAggregates as $agg) {
                $taxCode = 'TAX';
                $taxLabel = sprintf('Tax %s%%', number_format((float) $agg['tax_rate'] * 100, 2));
                $taxId = $agg['tax_id'] ?? null;

                if ($taxId !== null) {
                    $tax = Tax::find($taxId);
                    if ($tax !== null) {
                        $taxCode = $tax->code;
                        $taxLabel = $tax->name;
                    }
                }

                InvoiceTax::create([
                    'invoice_id' => $invoice->id,
                    'tax_id' => $taxId,
                    'tax_code' => $taxCode,
                    'tax_label' => $taxLabel,
                    'rate' => $agg['tax_rate'],
                    'base' => $agg['base'],
                    'amount' => $agg['amount'],
                    'is_inclusive' => $agg['inclusive'],
                ]);
            }

            $invoice->recomputeTotals();

            $this->emit(new InvoiceCreated($invoice));

            return $invoice->fresh();
        });
    }

    /**
     * HF1ter CONF-T4 — resolve the invoice currency.
     *
     * Priority:
     *   1. Explicit `currency` input (must exist in Currency for this tenant).
     *   2. Active base Currency row for the establishment.
     *   3. Establishment.currency column (set at creation).
     *   4. Fallback to 'EUR' with a warning log.
     */
    private function resolveCurrency(string $establishmentId, ?string $inputCurrency): string
    {
        if ($inputCurrency !== null && $inputCurrency !== '') {
            $exists = Currency::query()
                ->where('establishment_id', $establishmentId)
                ->where('code', $inputCurrency)
                ->where('status', Currency::STATUS_ACTIVE)
                ->exists();
            if ($exists) {
                return $inputCurrency;
            }
        }

        $base = Currency::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_base', true)
            ->where('status', Currency::STATUS_ACTIVE)
            ->value('code');

        if ($base !== null && $base !== '') {
            return $base;
        }

        $establishmentCurrency = \App\Domain\Establishment\Models\Establishment::query()
            ->where('id', $establishmentId)
            ->value('currency');

        if ($establishmentCurrency !== null && $establishmentCurrency !== '') {
            return $establishmentCurrency;
        }

        Log::warning('CreateInvoiceAction: no currency resolved, falling back to EUR', [
            'establishment_id' => $establishmentId,
        ]);

        return 'EUR';
    }

    /**
     * Chantier 4 — M30-É1/X1 : « les lignes de facture sont construites
     * depuis le folio, jamais saisies indépendamment » (M30-7). Sans
     * ce correctif, un appel à `POST establishment/billing/invoices`
     * avec seulement `folio_id`/`scope` (sans `lines` explicite)
     * créait une facture à zéro ligne, silencieusement — la règle
     * M30-6 (somme des factures ventilées = total du folio) ne
     * pouvait jamais être garantie pour ce chemin générique.
     *
     * `ConsolidateFolioIntoInvoiceAction` (facture de séjour au
     * check-out) et `SplitFolioByServiceAction` (ventilation)
     * construisaient déjà correctement leurs lignes en amont, sans
     * passer par ce TODO — ce correctif ferme le seul chemin qui
     * l'empruntait réellement : la création manuelle générique.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resolveLines(CreateInvoiceInput $input, Invoice $invoice): array
    {
        if ($input->lines !== []) {
            return $input->lines;
        }

        if ($input->folio_id === null) {
            return [];
        }

        $charges = \App\Domain\Folio\Models\FolioCharge::query()
            ->where('folio_id', $input->folio_id)
            ->when(
                $input->scope !== 'GLOBAL',
                fn ($q) => $q->whereIn(
                    'source',
                    array_map(
                        fn ($c) => $c->value,
                        array_filter(
                            \App\Domain\Folio\Enums\FolioChargeSource::cases(),
                            fn ($c) => $c->invoiceScope() === $input->scope,
                        ),
                    ),
                ),
            )
            ->orderBy('occurred_at')
            ->get();

        return $charges->map(fn ($c): array => [
            'source' => $c->source?->value,
            'source_id' => $c->id,
            'description' => $c->description,
            'quantity' => (float) $c->quantity,
            'unit_price' => ((float) $c->unit_price_cents) / 100,
            'tax_rate' => 0.0,
            'tax_id' => $c->tax_id,
            'tax_inclusive' => false,
            'service_date' => $c->occurred_at?->toDateString(),
        ])->all();
    }
}
