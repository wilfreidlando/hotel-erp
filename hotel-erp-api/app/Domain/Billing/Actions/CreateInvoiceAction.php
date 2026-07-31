<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreateInvoiceInput;
use App\Domain\Billing\Events\InvoiceCreated;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceLine;
use App\Domain\Billing\Models\InvoiceTax;
use App\Domain\Configuration\Actions\NextDocumentNumberAction;
use App\Domain\Configuration\Models\DocumentSequence;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Create a formal invoice.
 *
 * Sprint B3 — HOTFIX-CHECKLIST.md#c1: invoice numbering now goes
 * through {@see NextDocumentNumberAction} (Configuration module) so
 * the per-establishment sequence is consistent with quotes, contracts,
 * and credit notes (Vol.1 §Module 6: "Numérotation personnalisable
 * des documents"). We no longer hand-roll a per-year count.
 *
 * - Generates a sequential per-establishment invoice number via
 *   Configuration.DocumentSequence (Vol.1 §Module 6).
 * - Snapshots line prices, descriptions, taxes at issue time.
 * - Auto-aggregates tax lines by (rate, inclusive) for the printable receipt.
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
                'currency' => 'EUR',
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

            // Snapshot line items.
            $lines = $this->resolveLines($input, $invoice);
            $sortOrder = 0;
            $taxAggregates = [];
            foreach ($lines as $lineData) {
                $sortOrder++;
                $amount = round(
                    $lineData['unit_price'] * $lineData['quantity'],
                    2,
                );
                $taxAmount = round($amount * ($lineData['tax_rate'] ?? 0), 2);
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
                    'tax_breakdown' => null,
                    'service_date' => $lineData['service_date'] ?? null,
                    'sort_order' => $sortOrder,
                ]);

                // Aggregate tax by rate.
                $rate = (string) ($lineData['tax_rate'] ?? 0);
                if ($taxAmount > 0) {
                    $taxAggregates[$rate] ??= ['base' => 0, 'amount' => 0, 'inclusive' => false];
                    $taxAggregates[$rate]['base'] += $amount;
                    $taxAggregates[$rate]['amount'] += $taxAmount;
                }
            }

            // Persist tax aggregate rows.
            foreach ($taxAggregates as $rate => $agg) {
                InvoiceTax::create([
                    'invoice_id' => $invoice->id,
                    'tax_code' => 'TVA',
                    'tax_label' => sprintf('TVA %s%%', number_format((float) $rate * 100, 2)),
                    'rate' => $rate,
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
     * @return array<int, array<string, mixed>>
     */
    private function resolveLines(CreateInvoiceInput $input, Invoice $invoice): array
    {
        if ($input->lines !== []) {
            return $input->lines;
        }

        // TODO: pull from the folio based on $input->scope. For V1 the
        // caller must provide lines explicitly.
        return [];
    }
}
