<?php

declare(strict_types=1);

namespace Tests\Feature\Terminal;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Room\Models\Room;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 8.4 — parcours minimal du portail Terminal (terrain,
 * hors-ligne), rejoué sans navigateur : login établissement réel →
 * émission d'un jeton PowerSync → remontée hors-ligne (sync/rooms) →
 * convergence par horloge logique (ADR-0004) → isolement.
 *
 * Pas de déconnexion explicite pour ce portail : le jeton PowerSync
 * est de courte durée (TTL, `powersync.jwt_ttl_seconds`) et il n'y a
 * pas de session classique à invalider — conforme à
 * `IssuePowerSyncTokenController` (JWT signé, sans état serveur).
 *
 * Source : docs/05-execution/prompt-session-parcours-portails-2026-08-09.md
 * Rejoue les preuves obtenues par curl le 9 août 2026, avec le
 * correctif qu'elles ont fait émerger :
 *   - `SyncRoomsController::syncRoom()` inversait la condition de
 *     `Room::isNewerThan()` — une écriture entrante plus récente
 *     était ignorée, une écriture périmée pouvait écraser une
 *     donnée plus fraîche : l'exact inverse de la convergence par
 *     horloge logique voulue par ADR-0004 (M-EX-12)
 *   - `changed_by_user_id` recevait le littéral `'sync'` au lieu de
 *     l'utilisateur authentifié — `room_status_history` est une FK
 *     UUID, la remontée échouait dès qu'un statut changeait réellement
 *     (M-EX-13)
 */
final class PortalJourneyTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;

    private Terminal $terminal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $this->establishment = Establishment::factory()->create();

        // `EnsureEstablishmentActive` (SA-É1/SA-10, pré-existant, non
        // lié au chantier 5) bloque toute route établissement dont le
        // groupe n'a pas d'abonnement actif — trouvé le 18 août 2026
        // en exécutant ce test pour la première fois contre une vraie
        // base. Aucune fabrique `Plan`/`Subscription` n'existe encore
        // dans le dépôt (comme dans `PlatformSeeder`) ; création
        // manuelle minimale, propre à ce test.
        $plan = Plan::create([
            'code' => 'test-plan-'.substr((string) $this->establishment->id, 0, 8),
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
            'group_id' => $this->establishment->group_id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $this->terminal = Terminal::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => 'active',
        ]);
    }

    #[Test]
    public function le_parcours_minimal_terminal_fonctionne_de_bout_en_bout(): void
    {
        $receptionist = User::factory()->create([
            'email' => 'reception@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        DB::table('user_establishment')->insert([
            'user_id' => $receptionist->id,
            'establishment_id' => $this->establishment->id,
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
            'user_id' => $receptionist->id,
            'role_id' => $role->id,
            'establishment_id' => $this->establishment->id,
            'granted_at' => now(),
        ]);

        $room = Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => 'vacant_dirty',
            'lamport_seq' => 5,
        ]);

        // --- LOGIN (établissement — le terminal s'authentifie via
        // le même compte, puis échange un jeton PowerSync dédié) ----
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'reception@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        $login->assertOk();
        $token = $login->json('meta.token');

        // --- Émission du jeton PowerSync (établissement + terminal) ---
        $syncToken = $this->withToken($token)
            ->withHeaders(['X-Terminal-Id' => $this->terminal->id])
            ->postJson('/api/v1/establishment/sync/token');
        $syncToken->assertOk()
            ->assertJsonPath('data.establishment_id', $this->establishment->id);
        $payload = json_decode(
            base64_decode(strtr(explode('.', $syncToken->json('data.token'))[1], '-_', '+/')),
            true,
        );
        expect($payload['establishment_id'])->toBe($this->establishment->id);
        expect($payload['terminal_id'])->toBe($this->terminal->id);

        // --- ACTION : remontée hors-ligne, écriture plus récente
        // (lamport_seq supérieur) → DOIT s'appliquer (ADR-0004) -------
        $newer = $this->withToken($token)->postJson('/api/v1/establishment/sync/rooms', [
            'terminal_id' => $this->terminal->id,
            'rooms' => [[
                'id' => $room->id,
                'number' => $room->number,
                'status' => 'vacant_clean',
                'lamport_seq' => 6,
            ]],
        ]);
        $newer->assertOk()->assertJsonPath('data.entities.0.status', 'vacant_clean');
        $this->assertDatabaseHas('room_status_history', [
            'room_id' => $room->id,
            'new_status' => 'vacant_clean',
            'changed_by_user_id' => $receptionist->id,
        ]);

        // --- Invariant ADR-0004 : écriture plus ANCIENNE (lamport_seq
        // inférieur) → doit être ignorée, jamais écraser -------------
        $older = $this->withToken($token)->postJson('/api/v1/establishment/sync/rooms', [
            'terminal_id' => $this->terminal->id,
            'rooms' => [[
                'id' => $room->id,
                'number' => $room->number,
                'status' => 'out_of_service',
                'lamport_seq' => 1,
            ]],
        ]);
        // Chantier 5, Lot 2 (ADR-0050 §2.3) : un rejet LWW n'est plus
        // silencieusement renvoyé comme un succès (ancien comportement,
        // corrigé ici) — il apparaît dans `rejected[]`, jamais dans
        // `entities[]`, et la chambre reste inchangée en base.
        $older->assertOk()
            ->assertJsonPath('data.entities', [])
            ->assertJsonPath('data.rejected.0.reason_code', 'LWW_STALE');
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'vacant_clean',
        ]);

        // --- ISOLEMENT : jeton PowerSync pour un autre établissement --
        $otherEstablishment = Establishment::factory()->create();
        $spoofed = $this->withToken($token)
            ->withHeaders(['X-Establishment-Id' => $otherEstablishment->id])
            ->postJson('/api/v1/establishment/sync/token');
        $spoofed->assertForbidden();
    }
}
