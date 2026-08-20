<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Folio;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Models\Folio;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 5, Lot 3 — preuve de bout en bout des trois routes Folio
 * jusqu'ici inexistantes (`postCharge`, `recordPayment`, `close`),
 * réellement idempotentes (ADR-0049), et du raccordement à
 * `PostPaymentAction` (sans lequel un encaissement ne solde jamais
 * le folio).
 */
final class FolioSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    private Reservation $reservation;

    private Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");
        $this->seed(RoleAndPermissionCatalogSeeder::class);

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();

        // `EnsureEstablishmentActive` (SA-É1/SA-10, pré-existant) bloque
        // toute route établissement sans abonnement actif du groupe —
        // même correctif que PortalJourneyTest.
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
            'role' => 'receptionist',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $role = Role::query()
            ->where('slug', EstablishmentRole::RECEPTIONIST->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $this->user->id,
            'role_id' => $role->id,
            'establishment_id' => $this->est->id,
            'granted_at' => now(),
        ]);

        $this->guest = new Guest();
        $this->guest->id = (string) Str::uuid();
        $this->guest->establishment_id = $this->est->id;
        $this->guest->first_name = 'Test';
        $this->guest->last_name = 'Guest';
        $this->guest->save();

        $this->reservation = Reservation::create([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->est->id,
            'reference' => 'FSY-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_id' => $this->guest->id,
            'guest_full_name' => 'Test Guest',
            'guest_email' => 'guest@example.com',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => ReservationStatus::CONFIRMED->value,
            'lamport_seq' => 1,
        ]);
    }

    private function openFolio(): Folio
    {
        return app(OpenFolioAction::class)->execute(new OpenFolioInput(
            establishment_id: $this->est->id,
            reservation_id: $this->reservation->id,
            guest_id: $this->guest->id,
            currency: 'EUR',
            opened_by_user_id: $this->user->id,
        ));
    }

    #[Test]
    public function post_charge_est_idempotente_sur_un_rejeu(): void
    {
        $folio = $this->openFolio();
        $key = (string) Str::uuid();

        $first = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/charges", [
            'description' => 'Supplément early check-in',
            'unit_price_cents' => 5000,
            'quantity' => 1,
            'idempotency_key' => $key,
        ]);
        $first->assertCreated();

        // Rejeu — même clé, même intention (coupure réseau simulée
        // après un ACK jamais reçu par le terminal).
        $second = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/charges", [
            'description' => 'Supplément early check-in',
            'unit_price_cents' => 5000,
            'quantity' => 1,
            'idempotency_key' => $key,
        ]);
        $second->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));

        $folio->refresh();
        $this->assertSame(5000, $folio->balance_cents, 'Un rejeu ne doit jamais facturer deux fois.');
        $this->assertSame(1, DB::table('folio_charges')->where('folio_id', $folio->id)->count());
    }

    #[Test]
    public function record_payment_solde_reellement_le_folio(): void
    {
        $folio = $this->openFolio();
        $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/charges", [
            'description' => 'Nuitée',
            'unit_price_cents' => 10000,
            'quantity' => 1,
        ])->assertCreated();

        $response = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/payments", [
            'method' => 'CASH',
            'amount' => '100.00',
        ]);

        $response->assertCreated();
        $this->assertSame(0, $response->json('data.balance_cents'));

        $folio->refresh();
        $this->assertSame(0, $folio->balance_cents, 'RecordPaymentAction seule ne solde jamais le folio — PostPaymentAction doit être appelée.');
        $this->assertSame(1, DB::table('folio_payments')->where('folio_id', $folio->id)->count());
    }

    #[Test]
    public function record_payment_rejoue_ne_solde_pas_deux_fois(): void
    {
        $folio = $this->openFolio();
        $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/charges", [
            'description' => 'Nuitée',
            'unit_price_cents' => 10000,
            'quantity' => 1,
        ])->assertCreated();

        $key = (string) Str::uuid();
        $payload = ['method' => 'CASH', 'amount' => '100.00', 'idempotency_key' => $key];

        $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/payments", $payload)->assertCreated();
        $second = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/payments", $payload);

        $second->assertCreated();
        $this->assertSame(0, $second->json('data.balance_cents'));
        $folio->refresh();
        $this->assertSame(0, $folio->balance_cents);
        $this->assertSame(1, DB::table('payments')->where('idempotency_key', $key)->count());
        $this->assertSame(1, DB::table('folio_payments')->where('folio_id', $folio->id)->count());
    }

    #[Test]
    public function close_refuse_un_solde_non_nul(): void
    {
        $folio = $this->openFolio();
        $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/charges", [
            'description' => 'Nuitée',
            'unit_price_cents' => 10000,
            'quantity' => 1,
        ])->assertCreated();

        $response = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/close");

        $response->assertStatus(422)->assertJsonPath('errors.0.code', 'FOLIO_NOT_BALANCED');
    }

    #[Test]
    public function close_rejouee_apres_succes_nest_pas_un_echec(): void
    {
        $folio = $this->openFolio();

        $first = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/close");
        $first->assertOk();
        $this->assertSame('CLOSED', $first->json('data.status'));

        // Rejeu après coupure — le folio est déjà dans l'état voulu,
        // ce n'est pas un second échec (traité comme un succès
        // idempotent par le contrôleur, FolioAlreadyClosedException
        // interceptée).
        $second = $this->actingAs($this->user)->postJson("/api/v1/establishment/folios/{$folio->id}/close");
        $second->assertOk();
        $this->assertSame('CLOSED', $second->json('data.status'));
    }

    #[Test]
    public function un_utilisateur_sans_role_adapte_est_refuse(): void
    {
        $folio = $this->openFolio();
        $outsider = User::factory()->create();
        DB::table('user_establishment')->insert([
            'user_id' => $outsider->id,
            'establishment_id' => $this->est->id,
            'role' => 'housekeeper',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $hkRole = Role::query()
            ->where('slug', EstablishmentRole::HOUSEKEEPER->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $outsider->id,
            'role_id' => $hkRole->id,
            'establishment_id' => $this->est->id,
            'granted_at' => now(),
        ]);

        $response = $this->actingAs($outsider)->postJson("/api/v1/establishment/folios/{$folio->id}/charges", [
            'description' => 'Nuitée',
            'unit_price_cents' => 10000,
        ]);

        $response->assertForbidden();
    }
}
