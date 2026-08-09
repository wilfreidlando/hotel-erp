<?php

declare(strict_types=1);

namespace Tests\Feature\Establishment;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Room\Models\Room;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 8.3 — parcours minimal du portail Établissement, rejoué
 * sans navigateur (login réel → room rack → action → isolement →
 * logout).
 *
 * Source : docs/05-execution/prompt-session-parcours-portails-2026-08-09.md
 * Rejoue les preuves obtenues par curl le 9 août 2026, avec les
 * correctifs qu'elles ont fait émerger — le lot le plus lourd de la
 * session, tout le portail établissement était inatteignable :
 *   - `routes/api.establishment.php` référençait
 *     `ScopeToCurrentEstablishment::class` sans `use` — chaque
 *     appel résolvait le nom court `"ScopeToCurrentEstablishment"`,
 *     introuvable pour le container (500 sur ~350 routes)
 *   - Cette même middleware pousse `app.current_establishment_id`
 *     via `set_config(..., true)` (SET LOCAL) hors transaction
 *     explicite — ne survit pas à la requête suivante, RLS bloque
 *     tout en silence ensuite
 *   - `LoginAction::issueFullSession()` renvoyait `$user->refresh()`
 *     qui recharge `userRoles` SANS le eager-load imbriqué `.role` —
 *     LazyLoadingViolationException dès qu'un rôle réel existe
 */
final class PortalJourneyTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $this->establishment = Establishment::factory()->create();
    }

    #[Test]
    public function le_parcours_minimal_etablissement_fonctionne_de_bout_en_bout(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);

        DB::table('user_establishment')->insert([
            'user_id' => $owner->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'owner',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $adminRole = Role::query()
            ->where('slug', EstablishmentRole::ADMINISTRATOR->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $owner->id,
            'role_id' => $adminRole->id,
            'establishment_id' => $this->establishment->id,
            'granted_at' => now(),
        ]);

        $room = Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => 'vacant_clean',
        ]);

        // --- LOGIN ---------------------------------------------------
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'owner@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        $login->assertOk()
            ->assertJsonPath('data.roles.0.role_slug', EstablishmentRole::ADMINISTRATOR->value)
            ->assertJsonPath('data.establishments.0.id', $this->establishment->id)
            ->assertJsonPath('meta.session.establishment_id', $this->establishment->id);
        $token = $login->json('meta.token');

        // --- LECTURE (room rack) -----------------------------------------
        $rack = $this->withToken($token)->getJson('/api/v1/establishment/rooms/rack');
        $rack->assertOk();
        expect(collect($rack->json('data'))->pluck('id'))->toContain($room->id);

        // --- ACTION tracée (changement de statut, ADR-0004 Lamport) ----
        $action = $this->withToken($token)
            ->postJson("/api/v1/establishment/rooms/{$room->id}/status", [
                'status' => 'vacant_dirty',
                'reason' => 'Épreuve parcours 8.3',
                // lamport_seq explicite : à seq égale (0 par défaut sur
                // une chambre fraîchement créée), la résolution LWW
                // retombe sur une comparaison de dates à la seconde
                // près (`isNewerThan`) — un test rapide tombe dans la
                // même seconde que la création et l'action est
                // silencieusement ignorée (aucune erreur, 200, statut
                // inchangé). Un lamport_seq strictement supérieur lève
                // l'ambiguïté, comme le fait un vrai client hors-ligne.
                'lamport_seq' => 1,
            ]);
        $action->assertOk()->assertJsonPath('data.status', 'vacant_dirty');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'updated',
            'auditable_type' => Room::class,
            'auditable_id' => $room->id,
        ]);

        // --- ISOLEMENT : usurpation d'un autre établissement -------------
        $otherEstablishment = Establishment::factory()->create();
        $spoofed = $this->withToken($token)
            ->withHeaders(['X-Establishment-Id' => $otherEstablishment->id])
            ->getJson('/api/v1/establishment/rooms/rack');
        $spoofed->assertForbidden();

        // --- DÉCONNEXION : le token est réellement révoqué -------------
        auth()->forgetGuards();
        $logout = $this->withToken($token)->postJson('/api/v1/auth/logout');
        $logout->assertOk()->assertJsonPath('data.revoked', true);

        auth()->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }
}
