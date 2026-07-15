<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Policies\InvitationPolicy;
use App\Domain\Identity\Policies\RolePolicy;
use App\Domain\Identity\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Policy unit tests — verify the authorization rules for each
 * entity in the Identity bounded context (Module 4).
 */
final class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    // ─── UserPolicy ────────────────────────────────────────────────────────

    #[Test]
    public function platform_admin_can_manage_any_user(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $user = User::factory()->create();

        $policy = new UserPolicy();

        $this->assertTrue($policy->view($admin, $user));
        $this->assertTrue($policy->update($admin, $user));
        $this->assertTrue($policy->delete($admin, $user));
        $this->assertTrue($policy->create($admin));
        $this->assertTrue($policy->resetPassword($admin, $user));
        $this->assertTrue($policy->assignRole($admin, $user));
    }

    #[Test]
    public function user_can_view_and_update_self(): void
    {
        $user = User::factory()->create();
        $policy = new UserPolicy();

        $this->assertTrue($policy->view($user, $user));
        $this->assertTrue($policy->update($user, $user));
    }

    #[Test]
    public function user_cannot_delete_self(): void
    {
        $user = User::factory()->create();
        $policy = new UserPolicy();

        $this->assertFalse($policy->delete($user, $user));
    }

    #[Test]
    public function manager_role_can_manage_user_in_same_establishment(): void
    {
        $est = Establishment::factory()->create();
        $manager = User::factory()->create();
        $target = User::factory()->create();

        $managerRole = Role::factory()->slug('manager')->create();
        UserRole::factory()->create([
            'user_id' => $manager->id,
            'role_id' => $managerRole->id,
            'establishment_id' => $est->id,
        ]);
        UserRole::factory()->create([
            'user_id' => $target->id,
            'role_id' => Role::factory()->create()->id,
            'establishment_id' => $est->id,
        ]);

        $policy = new UserPolicy();

        $this->assertTrue($policy->view($manager, $target));
        $this->assertTrue($policy->update($manager, $target));
        $this->assertTrue($policy->delete($manager, $target));
    }

    #[Test]
    public function user_without_admin_role_cannot_manage_other_users(): void
    {
        $manager = User::factory()->create();
        $target = User::factory()->create();

        $policy = new UserPolicy();
        $this->assertFalse($policy->update($manager, $target));
        $this->assertFalse($policy->delete($manager, $target));
    }

    // ─── RolePolicy ────────────────────────────────────────────────────────

    #[Test]
    public function role_catalogue_is_readable_by_any_authenticated_user(): void
    {
        $user = User::factory()->create();
        $policy = new RolePolicy();
        $role = Role::factory()->create();

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $role));
    }

    #[Test]
    public function role_creation_requires_platform_admin(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->platformAdmin()->create();
        $policy = new RolePolicy();

        $this->assertFalse($policy->create($user));
        $this->assertTrue($policy->create($admin));
    }

    #[Test]
    public function role_delete_blocked_for_system_role(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $role = Role::factory()->slug('super_admin')->create();
        $this->assertTrue($role->is_system);

        $policy = new RolePolicy();
        $this->assertFalse($policy->delete($admin, $role));
    }

    // ─── InvitationPolicy ──────────────────────────────────────────────────

    #[Test]
    public function platform_admin_can_create_invitation(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $policy = new InvitationPolicy();
        $this->assertTrue($policy->create($admin));
    }

    #[Test]
    public function manager_can_create_invitation(): void
    {
        $est = Establishment::factory()->create();
        $manager = User::factory()->create();
        $managerRole = Role::factory()->slug('manager')->create();
        UserRole::factory()->create([
            'user_id' => $manager->id,
            'role_id' => $managerRole->id,
            'establishment_id' => $est->id,
        ]);

        $policy = new InvitationPolicy();
        $this->assertTrue($policy->create($manager));
    }

    #[Test]
    public function receptionist_cannot_create_invitation(): void
    {
        $user = User::factory()->create();
        $recepRole = Role::factory()->slug('receptionist')->create();
        $est = Establishment::factory()->create();
        UserRole::factory()->create([
            'user_id' => $user->id,
            'role_id' => $recepRole->id,
            'establishment_id' => $est->id,
        ]);

        $policy = new InvitationPolicy();
        $this->assertFalse($policy->create($user));
    }

    #[Test]
    public function manager_can_view_invitation_in_own_establishment(): void
    {
        $est = Establishment::factory()->create();
        $role = Role::factory()->create();
        $invitation = UserInvitation::create([
            'establishment_id' => $est->id,
            'role_id' => $role->id,
            'email' => 'invitee@example.com',
            'token_hash' => hash('sha256', 'token'),
            'expires_at' => now()->addDay(),
        ]);

        $manager = User::factory()->create();
        $managerRole = Role::factory()->slug('establishment_admin')->create();
        UserRole::factory()->create([
            'user_id' => $manager->id,
            'role_id' => $managerRole->id,
            'establishment_id' => $est->id,
        ]);

        $policy = new InvitationPolicy();
        $this->assertTrue($policy->view($manager, $invitation));
        $this->assertTrue($policy->revoke($manager, $invitation));
    }

    #[Test]
    public function manager_cannot_view_invitation_in_other_establishment(): void
    {
        $est1 = Establishment::factory()->create();
        $est2 = Establishment::factory()->create();
        $role = Role::factory()->create();
        $invitation = UserInvitation::create([
            'establishment_id' => $est1->id,
            'role_id' => $role->id,
            'email' => 'invitee@example.com',
            'token_hash' => hash('sha256', 'token'),
            'expires_at' => now()->addDay(),
        ]);

        $manager = User::factory()->create();
        $managerRole = Role::factory()->slug('establishment_admin')->create();
        UserRole::factory()->create([
            'user_id' => $manager->id,
            'role_id' => $managerRole->id,
            'establishment_id' => $est2->id,
        ]);

        $policy = new InvitationPolicy();
        $this->assertFalse($policy->view($manager, $invitation));
    }
}
