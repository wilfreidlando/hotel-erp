<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserSession;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pure model unit tests for the Identity bounded context (Module 4).
 *
 * Verifies:
 *   - Traits and casts are wired correctly.
 *   - Relations are typed correctly.
 *   - Constants and lifecycle helpers (isActive, isPending, isRevoked).
 */
final class ModelsTest extends TestCase
{
    use RefreshDatabase;

    // ─── Role ───────────────────────────────────────────────────────────────

    #[Test]
    public function role_uses_uuid_and_observability(): void
    {
        $this->assertContains(HasUuids::class, class_uses(Role::class));
        $this->assertContains(\App\Support\Audit\ObservesAuditable::class, class_uses(Role::class));
    }

    #[Test]
    public function role_exposes_built_in_slug_constants(): void
    {
        $this->assertSame('super_admin', Role::SLUG_SUPER_ADMIN);
        $this->assertSame('group_admin', Role::SLUG_GROUP_ADMIN);
        $this->assertSame('establishment_admin', Role::SLUG_ESTABLISHMENT_ADMIN);
        $this->assertSame('manager', Role::SLUG_MANAGER);
        $this->assertSame('receptionist', Role::SLUG_RECEPTIONIST);
    }

    #[Test]
    public function role_has_permissions_relations(): void
    {
        $role = new Role();
        $this->assertInstanceOf(BelongsToMany::class, $role->permissions());
        $this->assertInstanceOf(HasMany::class, $role->userRoles());
    }

    #[Test]
    public function role_is_system_and_priority_casts(): void
    {
        $role = new Role();
        $this->assertSame('boolean', $role->getCasts()['is_system']);
        $this->assertSame('integer', $role->getCasts()['priority']);
        $this->assertSame('array', $role->getCasts()['metadata']);
    }

    #[Test]
    public function role_find_by_slug_returns_match(): void
    {
        $role = Role::factory()->slug('receptionist')->create();
        $found = Role::findBySlug('receptionist');

        $this->assertNotNull($found);
        $this->assertSame($role->id, $found->id);
    }

    #[Test]
    public function role_permission_slugs_returns_array(): void
    {
        $role = Role::factory()->create();
        $perm1 = Permission::create(['slug' => 'users.view', 'name' => 'View users', 'group' => 'users']);
        $perm2 = Permission::create(['slug' => 'users.manage', 'name' => 'Manage users', 'group' => 'users']);

        $role->permissions()->attach([$perm1->id, $perm2->id]);

        $slugs = $role->permissionSlugs();
        sort($slugs);
        $this->assertSame(['users.manage', 'users.view'], $slugs);
    }

    // ─── Permission ─────────────────────────────────────────────────────────

    #[Test]
    public function permission_exposes_built_in_constants(): void
    {
        $this->assertSame('users.manage', Permission::USERS_MANAGE);
        $this->assertSame('roles.manage', Permission::ROLES_MANAGE);
        $this->assertSame('invitations.manage', Permission::INVITATIONS_MANAGE);
        $this->assertSame('sessions.manage', Permission::SESSIONS_MANAGE);
    }

    #[Test]
    public function permission_is_system_is_boolean(): void
    {
        $p = new Permission();
        $this->assertSame('boolean', $p->getCasts()['is_system']);
    }

    #[Test]
    public function permission_has_roles_relation(): void
    {
        $p = new Permission();
        $this->assertInstanceOf(BelongsToMany::class, $p->roles());
    }

    // ─── UserRole ───────────────────────────────────────────────────────────

    #[Test]
    public function user_role_uses_uuid_and_belongs_to_tenant(): void
    {
        $traits = class_uses(UserRole::class);
        $this->assertContains(HasUuids::class, $traits);
        $this->assertContains(BelongsToTenant::class, $traits);
    }

    #[Test]
    public function user_role_exposes_belongs_to_relations(): void
    {
        $ur = new UserRole();
        $this->assertInstanceOf(BelongsTo::class, $ur->user());
        $this->assertInstanceOf(BelongsTo::class, $ur->role());
        $this->assertInstanceOf(BelongsTo::class, $ur->establishment());
        $this->assertInstanceOf(BelongsTo::class, $ur->department());
    }

    #[Test]
    public function user_role_is_active_returns_false_when_revoked(): void
    {
        $ur = new UserRole(['revoked_at' => now()]);
        $this->assertFalse($ur->isActive());
    }

    #[Test]
    public function user_role_is_active_returns_false_when_expired(): void
    {
        $ur = new UserRole(['expires_at' => now()->subDay()]);
        $this->assertFalse($ur->isActive());
    }

    #[Test]
    public function user_role_is_active_returns_true_when_active(): void
    {
        $ur = new UserRole();
        $this->assertTrue($ur->isActive());
    }

    // ─── UserInvitation ─────────────────────────────────────────────────────

    #[Test]
    public function user_invitation_uses_uuid_and_belongs_to_tenant(): void
    {
        $traits = class_uses(UserInvitation::class);
        $this->assertContains(HasUuids::class, $traits);
        $this->assertContains(BelongsToTenant::class, $traits);
    }

    #[Test]
    public function user_invitation_exposes_belongs_to_relations(): void
    {
        $inv = new UserInvitation();
        $this->assertInstanceOf(BelongsTo::class, $inv->establishment());
        $this->assertInstanceOf(BelongsTo::class, $inv->role());
        $this->assertInstanceOf(BelongsTo::class, $inv->inviter());
    }

    #[Test]
    public function user_invitation_lifecycle(): void
    {
        $pending = new UserInvitation(['expires_at' => now()->addDay()]);
        $this->assertTrue($pending->isPending());
        $this->assertFalse($pending->isAccepted());
        $this->assertFalse($pending->isRevoked());
        $this->assertFalse($pending->isExpired());

        $accepted = new UserInvitation(['expires_at' => now()->addDay(), 'accepted_at' => now()]);
        $this->assertTrue($accepted->isAccepted());
        $this->assertFalse($accepted->isPending());

        $revoked = new UserInvitation(['expires_at' => now()->addDay(), 'revoked_at' => now()]);
        $this->assertTrue($revoked->isRevoked());
        $this->assertFalse($revoked->isPending());

        $expired = new UserInvitation(['expires_at' => now()->subHour()]);
        $this->assertTrue($expired->isExpired());
        $this->assertFalse($expired->isPending());
    }

    #[Test]
    public function user_invitation_default_expiry_is_72_hours(): void
    {
        $expiry = UserInvitation::defaultExpiry();
        $expected = now()->addHours(72);
        $this->assertEqualsWithDelta($expected->timestamp, $expiry->timestamp, 5);
    }

    // ─── UserSession ────────────────────────────────────────────────────────

    #[Test]
    public function user_session_uses_uuid_and_belongs_to_tenant(): void
    {
        $traits = class_uses(UserSession::class);
        $this->assertContains(HasUuids::class, $traits);
        $this->assertContains(BelongsToTenant::class, $traits);
    }

    #[Test]
    public function user_session_exposes_belongs_to_relations(): void
    {
        $s = new UserSession();
        $this->assertInstanceOf(BelongsTo::class, $s->user());
        $this->assertInstanceOf(BelongsTo::class, $s->establishment());
    }

    #[Test]
    public function user_session_active_and_revoked(): void
    {
        $active = new UserSession();
        $this->assertTrue($active->isActive());
        $this->assertFalse($active->isRevoked());

        $revoked = new UserSession(['revoked_at' => now()]);
        $this->assertFalse($revoked->isActive());
        $this->assertTrue($revoked->isRevoked());
    }

    // ─── User (RBAC extensions) ─────────────────────────────────────────────

    #[Test]
    public function user_exposes_user_relations(): void
    {
        $user = new User();
        $this->assertInstanceOf(HasMany::class, $user->userRoles());
        $this->assertInstanceOf(HasMany::class, $user->invitationsCreated());
        $this->assertInstanceOf(HasMany::class, $user->sessions());
    }

    #[Test]
    public function user_uses_soft_deletes(): void
    {
        $this->assertContains(SoftDeletes::class, class_uses(User::class));
    }
}
