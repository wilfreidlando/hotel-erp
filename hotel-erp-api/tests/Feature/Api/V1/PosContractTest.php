<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Models\Payment;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Pos\Models\PosItem;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Factories\Domain\Pos\Models\PosItemFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c3 — POS contract bugs.
 *
 * Bug 1: SettlePosSaleAction direct-channel needs STANDALONE_CASH
 *        because no folio is open for direct cash sales.
 * Bug 2: SettleModal enum must include all 7 backend methods.
 * Bug 3: sendLinesToKitchen / markLineServed routes must work.
 *
 * Sprint F5 — Fix F5 (écart audit portail 2026-08-21) : le frontend
 * `/kds` lit `tickets.data.data` (enveloppe paginée ADR-0005). Ces
 * tests verrouillent la forme de la réponse de `listKitchenTickets`
 * pour qu'elle ne régresse pas.
 */
final class PosContractTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    private PosTable $table;

    private PosItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        \DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();

        // `EnsureEstablishmentActive` (pré-existant) bloque toute route
        // établissement sans abonnement actif du groupe — même
        // correctif que `PortalJourneyTest`/`FolioSyncTest` (chantier 5).
        $plan = Plan::create([
            'code' => 'test-plan-' . substr((string) $this->est->id, 0, 8),
            'name' => 'Plan de test',
            'status' => Plan::STATUS_ACTIVE,
            'billing_period' => Plan::PERIOD_MONTHLY,
            'price' => 65_000,
            'currency' => 'XAF',
            'included_notifications_per_period' => 0,
            'included_storage_bytes' => 0,
            'included_users' => 10,
            'included_establishments' => 10,
            'overage_policy' => Plan::OVERAGE_BLOCK,
            'overage_unit_price' => 0,
            'features' => [],
            'trial_days' => 0,
        ]);
        Subscription::withoutGroupScope()->create([
            'plan_id' => $plan->id,
            'group_id' => $group->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);

        // Attach the user to the establishment so TenancyContext can
        // resolve the scope (mid-required for pos routes).
        \DB::table('user_establishment')->insert([
            'user_id' => $this->user->id,
            'establishment_id' => $this->est->id,
            'role' => 'manager',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->table = PosTable::factory()->create([
            'establishment_id' => $this->est->id,
            'status' => PosTable::STATUS_FREE,
        ]);

        $this->item = PosItemFactory::new()->create([
            'establishment_id' => $this->est->id,
            'price' => 10.0,
            'tax_id' => null,
        ]);
    }

    // ─── Bug 1 — STANDALONE_CASH ─────────────────────────────────────────

    public function test_record_payment_accepts_standalone_cash_without_folio_or_invoice(): void
    {
        // Sprint A3 — C3.1: a POS direct sale settled in cash doesn't
        // have an open folio. We allow `folio_id` AND `invoice_id` both
        // null when `kind === STANDALONE_CASH`.
        $action = app(RecordPaymentAction::class);
        $payment = $action->execute(new CreatePaymentInput(
            establishment_id: $this->est->id,
            method: 'CASH',
            amount: '25.00',
            currency: 'EUR',
            folio_id: null,
            invoice_id: null,
            kind: 'STANDALONE_CASH',
            provider_reference: null,
        ));

        $this->assertSame('STANDALONE_CASH', $payment->kind);
        $this->assertSame('25.00', (string) $payment->amount);
        $this->assertNull($payment->folio_id);
        $this->assertNull($payment->invoice_id);
    }

    public function test_record_payment_rejects_missing_target_when_kind_is_not_standalone(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A payment must target exactly one');

        app(RecordPaymentAction::class)->execute(new CreatePaymentInput(
            establishment_id: $this->est->id,
            method: 'CASH',
            amount: '10.00',
            currency: 'EUR',
            folio_id: null,
            invoice_id: null,
            kind: 'SETTLEMENT', // not STANDALONE_CASH → must fail
        ));
    }

    public function test_payment_kind_constants_include_standalone_cash(): void
    {
        $this->assertContains('STANDALONE_CASH', Payment::KINDS);
    }

    // ─── Bug 3 — markLineServed ──────────────────────────────────────────

    public function test_mark_line_served_endpoint_transitions_ready_line_to_served(): void
    {
        $sale = $this->makeOpenSale('R-20260731-0001');
        $line = $this->makeSaleLine($sale->id, PosSaleLine::STATUS_READY, 2.0, 20.0);

        $response = $this->postJson("/api/v1/establishment/pos/sales/{$sale->id}/lines/{$line->id}/serve", [], [
            'Authorization' => 'Bearer ' . $this->login(),
        ]);
        $response->assertOk();

        $line->refresh();
        $this->assertSame(PosSaleLine::STATUS_SERVED, $line->status);
    }

    public function test_send_line_to_kitchen_endpoint_advances_draft_line(): void
    {
        $sale = $this->makeOpenSale('R-20260731-0002');
        $line = $this->makeSaleLine($sale->id, PosSaleLine::STATUS_DRAFT, 1.0, 10.0);

        $response = $this->postJson("/api/v1/establishment/pos/sales/{$sale->id}/lines/{$line->id}/send-to-kitchen", [], [
            'Authorization' => 'Bearer ' . $this->login(),
        ]);
        $response->assertOk();

        $line->refresh();
        $this->assertSame(PosSaleLine::STATUS_SENT, $line->status);
    }

    // ─── F5 — listKitchenTickets wire-format ──────────────────────────────
    //
    // L'écran `/kds` (terminal) lit `tickets.data.data` (enveloppe
    // paginée ADR-0005). Si la réponse redevient un tableau brut, l'écran
    // plante avec `(tickets.data ?? []).map is not a function`.

    public function test_list_kitchen_tickets_returns_paginated_envelope(): void
    {
        $sale = $this->makeOpenSale('R-20260731-K001');
        $line = $this->makeSaleLine($sale->id, PosSaleLine::STATUS_SENT, 2.0, 20.0);
        $line->station = 'KITCHEN';
        $line->sent_at = now()->subSeconds(42);
        $line->save();

        $response = $this->getJson(
            '/api/v1/establishment/pos/kitchen/tickets?establishment_id=' . $this->est->id,
            ['Authorization' => 'Bearer ' . $this->login()],
        );

        $response->assertOk();

        // Enveloppe, pas tableau brut.
        $body = $response->json();
        $this->assertIsArray($body, 'Response must be JSON object, not array.');
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);

        // `data` est un tableau de lignes.
        $this->assertIsArray($body['data']);
        $this->assertCount(1, $body['data']);

        // Chaque ligne expose la forme promise au frontend
        // (cf. `KitchenTicket` dans `@hotel-erp/domain-types`).
        $row = $body['data'][0];
        $this->assertSame($line->id, $row['id']);
        $this->assertSame($sale->id, $row['sale_id']);
        $this->assertSame('R-20260731-K001', $row['sale_number']);
        $this->assertSame('KITCHEN', $row['station']);
        $this->assertSame($this->item->name, $row['item_name']);
        $this->assertSame('2', $row['quantity']);
        $this->assertSame(PosSaleLine::STATUS_SENT, $row['status']);
        $this->assertIsInt($row['age_seconds']);
        $this->assertGreaterThanOrEqual(0, $row['age_seconds']);
    }

    public function test_list_kitchen_tickets_filters_by_station_query_param(): void
    {
        $sale = $this->makeOpenSale('R-20260731-K002');

        $kitchenLine = $this->makeSaleLine($sale->id, PosSaleLine::STATUS_SENT, 1.0, 10.0);
        $kitchenLine->station = 'KITCHEN';
        $kitchenLine->save();

        $barLine = $this->makeSaleLine($sale->id, PosSaleLine::STATUS_SENT, 1.0, 10.0);
        $barLine->station = 'BAR';
        $barLine->save();

        $response = $this->getJson(
            '/api/v1/establishment/pos/kitchen/tickets?establishment_id=' . $this->est->id . '&station=BAR',
            ['Authorization' => 'Bearer ' . $this->login()],
        );

        $response->assertOk();
        $body = $response->json();
        $this->assertCount(1, $body['data']);
        $this->assertSame('BAR', $body['data'][0]['station']);
    }

    public function test_bump_kitchen_line_advances_status(): void
    {
        $sale = $this->makeOpenSale('R-20260731-K003');
        $line = $this->makeSaleLine($sale->id, PosSaleLine::STATUS_SENT, 1.0, 10.0);
        $line->station = 'KITCHEN';
        $line->save();

        $response = $this->postJson("/api/v1/establishment/pos/kitchen/tickets/{$line->id}/bump", [], [
            'Authorization' => 'Bearer ' . $this->login(),
        ]);

        $response->assertOk();
        $line->refresh();
        $this->assertSame(PosSaleLine::STATUS_IN_PREP, $line->status);
    }

    private function makeOpenSale(string $number): PosSale
    {
        $sale = new PosSale();
        $sale->id = (string) \Illuminate\Support\Str::uuid();
        $sale->establishment_id = $this->est->id;
        $sale->number = $number;
        $sale->channel = PosSale::CHANNEL_DIRECT;
        $sale->status = PosSale::STATUS_OPEN;
        $sale->currency = 'EUR';
        $sale->opened_at = now();
        $sale->server_user_id = $this->user->id;
        $sale->subtotal = 0;
        $sale->tax_total = 0;
        $sale->total = 0;
        $sale->paid_amount = 0;
        $sale->save();

        return $sale;
    }

    private function makeSaleLine(string $saleId, string $status, float $qty, float $lineTotal): PosSaleLine
    {
        $line = new PosSaleLine();
        $line->id = (string) \Illuminate\Support\Str::uuid();
        $line->sale_id = $saleId;
        $line->item_id = $this->item->id;
        $line->item_name = $this->item->name;
        $line->quantity = $qty;
        $line->unit_price = 10.0;
        $line->amount = $lineTotal;
        $line->tax_rate = 0;
        $line->tax_amount = 0;
        $line->discount_amount = 0;
        $line->status = $status;
        $line->sort_order = 0;
        $line->save();

        return $line;
    }

    private function login(): string
    {
        // Issue a token directly via the model to avoid Sanctum state.
        return $this->user->createToken('test')->plainTextToken;
    }
}