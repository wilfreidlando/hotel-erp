<?php

declare(strict_types=1);

namespace Tests\Feature\Group;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Room\Models\Room;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 8.2 — parcours minimal du portail Groupe, rejoué sans
 * navigateur (login réel → lecture consolidée → action → isolement →
 * logout).
 *
 * Source : docs/05-execution/prompt-session-parcours-portails-2026-08-09.md
 * Rejoue les preuves obtenues par curl le 9 août 2026, avec les
 * correctifs qu'elles ont fait émerger :
 *   - Aucun compte n'avait de rattachement `user_groups` (M-EX-01)
 *   - `user_groups` (éligibilité) et `user_roles` (permissions) sont
 *     deux mécanismes déconnectés — un compte peut se connecter et
 *     se voir refuser toute permission si un seul des deux est posé
 *     (M-EX-05)
 *   - `EnsureGroupContext` ne poussait jamais `app.current_group_id`
 *     côté Postgres — RLS bloquait silencieusement (M-EX-06)
 *   - `GetGroupDashboardAction` sans bypass RLS + bug `array_column`
 *     sur `rooms.total` → `rooms_total` toujours à 0 (M-EX-07)
 */
final class PortalJourneyTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);

        $this->group = Group::factory()->create(['name' => 'Sunrise Hospitality Test']);
        $this->establishment = Establishment::factory()->create(['group_id' => $this->group->id]);
        Room::factory()->count(3)->create(['establishment_id' => $this->establishment->id]);
    }

    #[Test]
    public function le_parcours_minimal_groupe_fonctionne_de_bout_en_bout(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);

        // Rattachement d'éligibilité (user_groups) — voir M-EX-01.
        UserEstablishmentGroup::create([
            'user_id' => $owner->id,
            'group_id' => $this->group->id,
            'role_slug' => GroupRole::GROUP_ADMIN->value,
            'active' => true,
            'joined_at' => now(),
        ]);

        // Rattachement RBAC (user_roles.group_id) — voir M-EX-05.
        $groupAdminRole = Role::query()
            ->where('slug', GroupRole::GROUP_ADMIN->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $owner->id,
            'role_id' => $groupAdminRole->id,
            'group_id' => $this->group->id,
            'granted_at' => now(),
        ]);

        // --- LOGIN ---------------------------------------------------
        $login = $this->postJson('/api/v1/group/auth/login', [
            'email' => 'owner@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        $login->assertOk()
            ->assertJsonPath('data.portal', 'group')
            ->assertJsonPath('data.user.group_id', $this->group->id)
            ->assertJsonPath('meta.redirect_to', '/group');
        $token = $login->json('data.token');

        // --- LECTURE (tableau de bord consolidé) -----------------------
        $dashboard = $this->withToken($token)->getJson('/api/v1/group/dashboard');
        $dashboard->assertOk()
            ->assertJsonPath('data.group_id', $this->group->id)
            ->assertJsonPath('data.totals.rooms_total', 3)
            ->assertJsonCount(1, 'data.establishments');

        // --- ACTION tracée (rôle custom groupe) -------------------------
        $action = $this->withToken($token)->postJson('/api/v1/group/roles', [
            'name' => 'Auditeur QA',
            'description' => 'Rôle custom créé pour la preuve du parcours 8.2',
            'base_on_slug' => GroupRole::GROUP_AUDITOR->value,
        ]);
        $action->assertCreated();
        $roleId = $action->json('data.id');
        $this->assertDatabaseHas('roles', [
            'id' => $roleId,
            'is_custom' => true,
            'owner_group_id' => $this->group->id,
        ]);

        // --- ISOLEMENT : usurpation d'un autre groupe via X-Group-Id ---
        $otherGroup = Group::factory()->create();
        $spoofed = $this->withToken($token)
            ->withHeaders(['X-Group-Id' => $otherGroup->id])
            ->getJson('/api/v1/group/dashboard');
        $spoofed->assertForbidden();

        // --- ISOLEMENT : un compte sans rattachement groupe est refusé -
        User::factory()->create([
            'email' => 'reception@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        auth()->forgetGuards();
        $this->postJson('/api/v1/group/auth/login', [
            'email' => 'reception@hotel-erp.local',
            'password' => 'Demo1234!',
        ])->assertStatus(422);

        // --- DÉCONNEXION : le token est réellement révoqué -------------
        auth()->forgetGuards();
        $logout = $this->withToken($token)->postJson('/api/v1/group/auth/logout');
        $logout->assertOk()->assertJsonPath('data.logged_out', true);

        auth()->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/group/auth/me')
            ->assertStatus(401);
    }
}
