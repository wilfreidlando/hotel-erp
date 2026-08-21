<?php

declare(strict_types=1);

namespace Tests\Feature\Group;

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
 * Audit sécurité portail groupe (21 août 2026) — `GroupMemberController`.
 *
 * Avant correction, `attach()` (`POST /group/members`) ne vérifiait
 * AUCUNE permission — ni middleware de route, ni contrôle inline —
 * et ne comparait jamais l'email ciblé à l'utilisateur courant
 * (contrairement à `detach()`). N'importe quel utilisateur
 * authentifié pouvait s'inviter lui-même dans n'importe quel groupe
 * accessible avec le rôle `group_admin` (élévation de privilège
 * triviale).
 *
 * Voir docs/01-metier/niveau-groupe/README.md §11 (GR-É15).
 */
final class GroupMemberSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
    }

    private function attachMember(Group $group, GroupRole $role): User
    {
        $user = User::factory()->create();

        UserEstablishmentGroup::create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'role_slug' => $role->value,
            'active' => true,
            'joined_at' => now(),
        ]);

        $roleModel = Role::query()
            ->where('slug', $role->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $roleModel->id,
            'group_id' => $group->id,
            'granted_at' => now(),
        ]);

        return $user;
    }

    public function test_a_member_with_no_grantable_role_cannot_self_attach_group_admin(): void
    {
        $group = Group::factory()->create();

        // Rôle le plus faible du catalogue groupe : ne peut rien
        // accorder (canGrantGroupRoles() === false).
        $weakUser = $this->attachMember($group, GroupRole::GROUP_AUDITOR);

        Sanctum::actingAs($weakUser, [], 'sanctum');

        $response = $this->postJson('/api/v1/group/members', [
            'email' => $weakUser->email,
            'role_slug' => GroupRole::GROUP_ADMIN->value,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('user_groups', [
            'user_id' => $weakUser->id,
            'group_id' => $group->id,
            'role_slug' => GroupRole::GROUP_ADMIN->value,
        ]);
    }

    public function test_an_authenticated_stranger_without_any_group_role_gets_403_not_group_admin(): void
    {
        // Défaut d'origine : AUCUNE vérification n'existait — un
        // utilisateur authentifié sans le moindre rattachement au
        // groupe ciblé pouvait s'auto-attribuer `group_admin`.
        $group = Group::factory()->create();
        $groupAdmin = $this->attachMember($group, GroupRole::GROUP_ADMIN);
        $stranger = User::factory()->create();

        Sanctum::actingAs($stranger, [], 'sanctum');

        $response = $this->withHeaders(['X-Group-Id' => $group->id])
            ->postJson('/api/v1/group/members', [
                'email' => $stranger->email,
                'role_slug' => GroupRole::GROUP_ADMIN->value,
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('user_groups', [
            'user_id' => $stranger->id,
            'group_id' => $group->id,
        ]);
    }

    public function test_a_legitimate_group_admin_can_invite_a_third_party_with_a_valid_role(): void
    {
        $group = Group::factory()->create();
        $groupAdmin = $this->attachMember($group, GroupRole::GROUP_ADMIN);
        $invitee = User::factory()->create();

        Sanctum::actingAs($groupAdmin, [], 'sanctum');

        $response = $this->postJson('/api/v1/group/members', [
            'email' => $invitee->email,
            'role_slug' => GroupRole::GROUP_CONTROLLER->value,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.email', $invitee->email);

        $this->assertDatabaseHas('user_groups', [
            'user_id' => $invitee->id,
            'group_id' => $group->id,
            'role_slug' => GroupRole::GROUP_CONTROLLER->value,
            'active' => true,
        ]);

        // Miroir RBAC — la permission catalogue doit être
        // effectivement résolvable pour l'invité (sans ce
        // rattachement `user_roles`, toute route
        // `require.permission:group.*` lui répondrait 403 malgré
        // son rôle groupe valide).
        $roleModel = Role::query()
            ->where('slug', GroupRole::GROUP_CONTROLLER->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $invitee->id,
            'group_id' => $group->id,
            'role_id' => $roleModel->id,
            'revoked_at' => null,
        ]);
    }

    public function test_a_group_admin_cannot_self_attach_even_a_valid_role(): void
    {
        // G3 — nul ne s'auto-attribue une habilitation, y compris le
        // responsable de groupe lui-même.
        $group = Group::factory()->create();
        $groupAdmin = $this->attachMember($group, GroupRole::GROUP_ADMIN);

        Sanctum::actingAs($groupAdmin, [], 'sanctum');

        $response = $this->postJson('/api/v1/group/members', [
            'email' => $groupAdmin->email,
            'role_slug' => GroupRole::GROUP_CONTROLLER->value,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseMissing('user_groups', [
            'user_id' => $groupAdmin->id,
            'group_id' => $group->id,
            'role_slug' => GroupRole::GROUP_CONTROLLER->value,
        ]);
    }
}
