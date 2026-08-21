<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Audit sécurité portail groupe (21 août 2026) — `GET /auth/me`.
 *
 * Avant correction, `AuthController::me()` ne résolvait que
 * `RoleScope::PLATFORM` ou `RoleScope::ESTABLISHMENT` — jamais
 * `RoleScope::GROUP`. Conséquence : `session.permissions` restait
 * `[]` pour toute session groupe, et le front ne pouvait masquer
 * AUCUNE action non autorisée dans le portail (les boutons
 * « Ajouter »/« Modifier »/« Supprimer »/« Révoquer » s'affichaient
 * identiquement à tous les rôles).
 *
 * `GET /auth/me` (et non `GET /group/auth/me`) est le point d'entrée
 * réellement câblé par `SessionProvider` pour tous les portails —
 * vérifié avant correction (voir le commentaire dans
 * `AuthController::me()`).
 *
 * Voir docs/01-metier/niveau-groupe/README.md §11 (GR-É18).
 */
final class AuthMeGroupScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
    }

    public function test_a_pure_group_session_resolves_group_scope_and_real_permissions(): void
    {
        $group = Group::factory()->create();
        $user = User::factory()->create();

        UserEstablishmentGroup::create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'role_slug' => GroupRole::GROUP_CONTROLLER->value,
            'active' => true,
            'joined_at' => now(),
        ]);
        $roleModel = Role::query()
            ->where('slug', GroupRole::GROUP_CONTROLLER->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $roleModel->id,
            'group_id' => $group->id,
            'granted_at' => now(),
        ]);

        // Aucun contexte établissement (pas de X-Establishment-Id) —
        // c'est le cas réel du portail groupe.
        // `->fresh()` : `User::factory()->create()` ne retourne pas
        // toutes les colonnes en mémoire (ex. `last_login_at`, jamais
        // fourni à la factory) — `UserResource` y accède, et le mode
        // strict Eloquent (`preventAccessingMissingAttributes`) lève
        // sinon une `MissingAttributeException`. Le flux réel
        // (`LoginAction::execute`) fait le même `->refresh()` avant
        // de sérialiser l'utilisateur.
        Sanctum::actingAs($user->fresh(), [], 'sanctum');

        $response = $this->getJson('/api/v1/auth/me');

        $response->assertOk();
        $response->assertJsonPath('data.scope', RoleScope::GROUP->value);
        $response->assertJsonPath('data.perimeter_id', $group->id);

        $permissions = $response->json('data.permissions');
        $this->assertIsArray($permissions);
        $this->assertNotEmpty($permissions, 'Une session groupe réelle doit recevoir des permissions non vides.');
        $this->assertContains('group.dashboard.view', $permissions);
        // Contrôleur de gestion groupe : aucun droit d'administration.
        $this->assertNotContains('group.establishment.create', $permissions);
    }

    public function test_a_user_with_no_context_at_all_gets_empty_permissions_fail_closed(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user->fresh(), [], 'sanctum');

        $response = $this->getJson('/api/v1/auth/me');

        $response->assertOk();
        $response->assertJsonPath('data.permissions', []);
    }
}
