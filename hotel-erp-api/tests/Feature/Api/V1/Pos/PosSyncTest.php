<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Pos;

use App\Domain\Billing\Models\Payment;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Factories\Domain\Pos\Models\PosItemFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 5, Lot 4 — preuve de bout en bout de la remontée POS + Caisse.
 *
 * Couvre : ouverture de vente idempotente sur id client (UUIDv7 généré
 * hors-ligne), règlement idempotent (garde contre le double
 * incrément de `paid_amount`), le règlement DIRECT/WALK_IN qui levait
 * systématiquement avant ce lot (STANDALONE_CASH jamais câblé),
 * transitions de ligne rejouables sans échec, et l'unification du
 * point d'entrée caisse (M31-É1) avec son vrai calcul théorique.
 */
final class PosSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");
        $this->seed(\Database\Seeders\RoleAndPermissionCatalogSeeder::class);

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();

        // `EnsureEstablishmentActive` (pré-existant) bloque toute route
        // établissement sans abonnement actif du groupe.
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

        DB::table('user_establishment')->insert([
            'user_id' => $this->user->id,
            'establishment_id' => $this->est->id,
            'role' => 'cashier',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $role = Role::query()
            ->where('slug', EstablishmentRole::POS_LEAD->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $this->user->id,
            'role_id' => $role->id,
            'establishment_id' => $this->est->id,
            'granted_at' => now(),
        ]);
    }

    private function openSaleViaHttp(array $overrides = []): PosSale
    {
        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/sales', array_merge([
            'establishment_id' => $this->est->id,
            'channel' => 'DIRECT',
            'covers' => 1,
        ], $overrides));
        $response->assertCreated();

        return PosSale::query()->findOrFail($response->json('data.id'));
    }

    private function addLine(PosSale $sale, float $unitPrice = 10.0, float $qty = 1.0): PosSaleLine
    {
        $item = PosItemFactory::new()->create([
            'establishment_id' => $this->est->id,
            'price' => $unitPrice,
            'tax_id' => null,
        ]);

        $line = new PosSaleLine();
        $line->id = (string) Str::uuid();
        $line->sale_id = $sale->id;
        $line->item_id = $item->id;
        $line->item_name = $item->name;
        $line->quantity = $qty;
        $line->unit_price = $unitPrice;
        $line->amount = $unitPrice * $qty;
        $line->tax_rate = 0;
        $line->tax_amount = 0;
        $line->discount_amount = 0;
        $line->status = PosSaleLine::STATUS_DRAFT;
        $line->sort_order = 0;
        $line->save();

        return $line;
    }

    // ─── openSale — idempotence sur id client ───────────────────────────

    #[Test]
    public function open_sale_avec_un_id_client_rejoue_ne_cree_pas_une_seconde_vente(): void
    {
        $saleId = (string) Str::uuid();

        $first = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/sales', [
            'establishment_id' => $this->est->id,
            'channel' => 'DIRECT',
            'id' => $saleId,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $first->assertCreated();
        $this->assertSame($saleId, $first->json('data.id'));

        // Rejeu — coupure simulée après un ACK jamais reçu par le
        // terminal : le client renvoie exactement la même ligne.
        $second = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/sales', [
            'establishment_id' => $this->est->id,
            'channel' => 'DIRECT',
            'id' => $saleId,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $second->assertCreated();
        $this->assertSame($saleId, $second->json('data.id'));

        $this->assertSame(1, PosSale::query()->where('id', $saleId)->count());
    }

    // ─── settle — idempotence et STANDALONE_CASH ────────────────────────

    #[Test]
    public function settle_rejoue_avec_la_meme_cle_ne_double_pas_le_montant_paye(): void
    {
        $sale = $this->openSaleViaHttp();
        $this->addLine($sale, 20.0, 1.0);

        $key = (string) Str::uuid();
        $payload = [
            'payments' => [['method' => 'CASH', 'amount' => 20.0]],
            'idempotency_key' => $key,
        ];

        $first = $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", $payload);
        $first->assertOk();
        $this->assertSame('20.00', (string) $first->json('data.paid_amount'));

        // Rejeu après coupure — la première tentative a réussi côté
        // serveur, seule la réponse s'est perdue.
        $second = $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", $payload);
        $second->assertOk();

        $sale->refresh();
        $this->assertSame('20.00', (string) $sale->paid_amount, 'Un rejeu ne doit jamais payer deux fois.');
        $this->assertSame(1, Payment::query()->where('establishment_id', $this->est->id)->count());
    }

    #[Test]
    public function settle_direct_en_especes_fonctionne_sans_folio(): void
    {
        // Avant ce lot, cette branche levait systématiquement une
        // InvalidArgumentException : `kind` défaut 'SETTLEMENT' avec
        // folio_id et invoice_id tous deux null n'est jamais autorisé.
        $sale = $this->openSaleViaHttp(['channel' => 'DIRECT']);
        $this->addLine($sale, 15.0, 1.0);

        $response = $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", [
            'payments' => [['method' => 'CASH', 'amount' => 15.0]],
        ]);

        $response->assertOk();
        $this->assertSame('paid', $response->json('data.status'));

        $payment = Payment::query()->where('establishment_id', $this->est->id)->firstOrFail();
        $this->assertSame('STANDALONE_CASH', $payment->kind);
        $this->assertNull($payment->folio_id);
        $this->assertNull($payment->invoice_id);
    }

    #[Test]
    public function un_second_reglement_sans_cle_correspondante_reste_un_vrai_rejet(): void
    {
        $sale = $this->openSaleViaHttp();
        $this->addLine($sale, 10.0, 1.0);

        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", [
            'payments' => [['method' => 'CASH', 'amount' => 10.0]],
        ])->assertOk();

        // Une seconde tentative de règlement réel (pas un rejeu, pas de
        // clé correspondante) sur une vente déjà réglée reste refusée —
        // jamais absorbée silencieusement.
        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", [
            'payments' => [['method' => 'CASH', 'amount' => 10.0]],
        ])->assertStatus(500);
    }

    // ─── Transitions de ligne — rejeu idempotent ────────────────────────

    #[Test]
    public function send_line_to_kitchen_rejouee_apres_succes_nest_pas_un_echec(): void
    {
        $sale = $this->openSaleViaHttp();
        $line = $this->addLine($sale);

        $first = $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/lines/{$line->id}/send-to-kitchen");
        $first->assertOk();

        $second = $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/lines/{$line->id}/send-to-kitchen");
        $second->assertOk();

        $line->refresh();
        $this->assertSame(PosSaleLine::STATUS_SENT, $line->status);
    }

    #[Test]
    public function void_line_rejouee_apres_succes_nest_pas_un_echec(): void
    {
        $sale = $this->openSaleViaHttp();
        $line = $this->addLine($sale);

        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/lines/{$line->id}/void", ['reason' => 'erreur de saisie'])
            ->assertOk();
        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/lines/{$line->id}/void", ['reason' => 'rejeu'])
            ->assertOk();

        $line->refresh();
        $this->assertSame(PosSaleLine::STATUS_VOIDED, $line->status);
        $this->assertSame('erreur de saisie', $line->voided_reason, 'Le premier motif est le fait — un rejeu ne l\'écrase jamais.');
    }

    // ─── Caisse — point d'entrée unique (M31-É1) et calcul réel ─────────

    #[Test]
    public function ancienne_route_billing_cash_sessions_nexiste_plus(): void
    {
        $this->actingAs($this->user)->getJson('/api/v1/establishment/billing/cash-sessions/current')
            ->assertNotFound();
    }

    #[Test]
    public function open_cash_session_rejette_une_seconde_ouverture(): void
    {
        $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', [
            'establishment_id' => $this->est->id,
            'opening_float' => '50.00',
        ])->assertCreated();

        $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', [
            'establishment_id' => $this->est->id,
            'opening_float' => '50.00',
        ])->assertStatus(409)->assertJsonPath('errors.0.code', 'CASH_SESSION_ALREADY_OPEN');
    }

    #[Test]
    public function open_cash_session_rejouee_avec_la_meme_cle_retrouve_la_meme_session(): void
    {
        $key = (string) Str::uuid();
        $payload = ['establishment_id' => $this->est->id, 'opening_float' => '50.00', 'idempotency_key' => $key];

        $first = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', $payload);
        $first->assertCreated();

        $second = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, DB::table('cash_sessions')->where('establishment_id', $this->est->id)->count());
    }

    #[Test]
    public function close_cash_session_calcule_le_theorique_a_partir_des_paiements_reels(): void
    {
        $open = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', [
            'establishment_id' => $this->est->id,
            'opening_float' => '100.00',
        ]);
        $open->assertCreated();
        $sessionId = $open->json('data.id');

        // Une vente réglée en espèces pendant la session — le solde
        // théorique doit l'inclure (ce que la copie `BillingController`
        // ne faisait jamais : `closing_theoretical` y restait figé à
        // `opening_float`).
        //
        // Settlement (PR #1.2 — ADR-0062 + D-032) applique l'arrondi
        // au multiple de 25 XAF : 30 → 25, écart -5 cents accumulé
        // sur `pos_sales.rounding_adjustment_cents`.
        $sale = $this->openSaleViaHttp();
        $this->addLine($sale, 30.0, 1.0);
        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", [
            'payments' => [['method' => 'CASH', 'amount' => 30.0]],
        ])->assertOk();

        $close = $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/cash-session/{$sessionId}/close", [
            'closing_actual' => '125.00',
        ]);
        $close->assertOk();
        // D-032 : le payment.amount est arrondi à 25 (multiple de 25),
        // closing_theoretical = 100 + 25 = 125.
        $this->assertSame('125.00', (string) $close->json('data.closing_theoretical'));
        $this->assertSame('0.00', (string) $close->json('data.discrepancy'));
    }

    #[Test]
    public function close_cash_session_rejouee_apres_succes_nest_pas_un_echec(): void
    {
        $open = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', [
            'establishment_id' => $this->est->id,
            'opening_float' => '50.00',
        ]);
        $sessionId = $open->json('data.id');
        $key = (string) Str::uuid();
        $payload = ['closing_actual' => '50.00', 'idempotency_key' => $key];

        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/cash-session/{$sessionId}/close", $payload)
            ->assertOk();
        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/cash-session/{$sessionId}/close", $payload)
            ->assertOk();
    }

    #[Test]
    public function close_cash_session_sans_cle_correspondante_reste_un_vrai_rejet(): void
    {
        $open = $this->actingAs($this->user)->postJson('/api/v1/establishment/pos/cash-session/open', [
            'establishment_id' => $this->est->id,
            'opening_float' => '50.00',
        ]);
        $sessionId = $open->json('data.id');

        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/cash-session/{$sessionId}/close", ['closing_actual' => '50.00'])
            ->assertOk();

        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/cash-session/{$sessionId}/close", ['closing_actual' => '999.00'])
            ->assertStatus(409)->assertJsonPath('errors.0.code', 'CASH_SESSION_ALREADY_CLOSED');
    }

    #[Test]
    public function une_table_libre_le_reste_apres_une_vente_sans_table(): void
    {
        // Contrôle de cohérence : une vente ouverte sans table (comptoir,
        // vente à emporter) ne doit toucher aucune table du plan de salle.
        $table = PosTable::factory()->create([
            'establishment_id' => $this->est->id,
            'status' => PosTable::STATUS_FREE,
        ]);
        $sale = $this->openSaleViaHttp();
        $this->addLine($sale, 5.0, 1.0);
        $this->actingAs($this->user)->postJson("/api/v1/establishment/pos/sales/{$sale->id}/settle", [
            'payments' => [['method' => 'CASH', 'amount' => 5.0]],
        ])->assertOk();

        $table->refresh();
        $this->assertSame(PosTable::STATUS_FREE, $table->status);
    }
}
