<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceLine;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 3 — M30-14/M30-15/D-032 : le nombre de décimales et la
 * règle d'arrondi sont des propriétés de la devise. Le franc CFA
 * (XAF) arrondit son total à payer au multiple de 25, avec un écart
 * matérialisé par `rounding_adjustment` — jamais absorbé
 * silencieusement dans le total.
 */
final class InvoiceRoundingTest extends TestCase
{
    use RefreshDatabase;

    private function makeInvoice(string $establishmentId, string $currencyCode): Invoice
    {
        return Invoice::create([
            'number' => 'TEST-' . uniqid(),
            'establishment_id' => $establishmentId,
            'customer_id' => (string) \Illuminate\Support\Str::uuid(),
            'customer_kind' => 'GUEST',
            'customer_name' => 'Client Test',
            'scope' => 'GLOBAL',
            'currency' => $currencyCode,
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'rounding_adjustment' => 0,
            'paid_amount' => 0,
            'balance' => 0,
            'status' => Invoice::STATUS_DRAFT,
        ]);
    }

    #[Test]
    public function a_xaf_total_rounds_to_the_nearest_multiple_of_25_with_an_explicit_adjustment(): void
    {
        $group = Group::factory()->create();
        $establishment = Establishment::factory()->create(['group_id' => $group->id]);
        Currency::factory()->xaf()->create(['establishment_id' => $establishment->id]);

        $invoice = $this->makeInvoice($establishment->id, 'XAF');
        InvoiceLine::create([
            'invoice_id' => $invoice->id,
            'description' => 'Nuitée',
            'quantity' => 1,
            'unit_price' => 12313,
            'amount' => 12313,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'sort_order' => 1,
        ]);

        $invoice->recomputeTotals();
        $invoice->refresh();

        $this->assertSame('12325.00', (string) $invoice->total);
        $this->assertSame('12.00', (string) $invoice->rounding_adjustment);
        $this->assertSame('12313.00', (string) $invoice->subtotal);
    }

    #[Test]
    public function a_xaf_total_already_a_multiple_of_25_has_no_adjustment(): void
    {
        $group = Group::factory()->create();
        $establishment = Establishment::factory()->create(['group_id' => $group->id]);
        Currency::factory()->xaf()->create(['establishment_id' => $establishment->id]);

        $invoice = $this->makeInvoice($establishment->id, 'XAF');
        InvoiceLine::create([
            'invoice_id' => $invoice->id,
            'description' => 'Nuitée',
            'quantity' => 1,
            'unit_price' => 12300,
            'amount' => 12300,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'sort_order' => 1,
        ]);

        $invoice->recomputeTotals();
        $invoice->refresh();

        $this->assertSame('12300.00', (string) $invoice->total);
        $this->assertSame('0.00', (string) $invoice->rounding_adjustment);
    }

    #[Test]
    public function a_eur_total_is_unaffected_by_the_25_increment_rule(): void
    {
        $group = Group::factory()->create();
        $establishment = Establishment::factory()->create(['group_id' => $group->id]);
        Currency::factory()->eur()->create(['establishment_id' => $establishment->id]);

        $invoice = $this->makeInvoice($establishment->id, 'EUR');
        InvoiceLine::create([
            'invoice_id' => $invoice->id,
            'description' => 'Nuitée',
            'quantity' => 1,
            'unit_price' => 123.45,
            'amount' => 123.45,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'sort_order' => 1,
        ]);

        $invoice->recomputeTotals();
        $invoice->refresh();

        $this->assertSame('123.45', (string) $invoice->total);
        $this->assertSame('0.00', (string) $invoice->rounding_adjustment);
    }

    #[Test]
    public function currency_without_a_db_row_falls_back_to_iso_defaults(): void
    {
        $establishmentId = (string) \Illuminate\Support\Str::uuid();

        // Aucune ligne `currencies` en base pour cet établissement —
        // repli sur les valeurs par défaut du code ISO (XAF = 0
        // décimale, incrément 25).
        $currency = Currency::resolveFor($establishmentId, 'XAF');

        $this->assertSame(0, $currency->decimal_places);
        $this->assertSame(25.0, $currency->effectiveRoundingIncrement());
    }
}
