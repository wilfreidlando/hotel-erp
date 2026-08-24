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

    // Chantier 26 — nettoyage de tests archéologiques : quatre tests
    // supprimés ici testaient une API qui n'a jamais existé sur les
    // modèles actuels (`Role::SLUG_*`, `Role::findBySlug()`,
    // `Role::permissionSlugs()`, `Permission::USERS_MANAGE` et
    // consorts, trait `ObservesAuditable` sur `Role`) — un design
    // antérieur au passage aux trois enums catalogue (`VendorRole`/
    // `GroupRole`/`EstablishmentRole`) et à `PermissionChecker`
    // comme unique moteur de résolution, jamais mis à jour depuis.
    //
    // Découverte significative en creusant pourquoi : l'ancien
    // `User::permissionSlugsOnEstablishment()` (avant sa fermeture en
    // M4-É11, voir `User.php`) appelait `$ur->role?->permissionSlugs()`
    // — une méthode qui n'a **jamais existé**. L'opérateur `?->` ne
    // protège que contre un objet NULL, jamais contre une méthode
    // manquante : cet appel levait une `Error` fatale (« Call to
    // undefined method ») à chaque invocation, pour tout utilisateur
    // NON platform-admin (les platform-admins court-circuitaient ce
    // chemin via le bypass `is_platform_admin`, également retiré en
    // M4-É11). `RoomPolicy`, `RoomCategoryPolicy`, `ConfigurationPolicy`,
    // `DocumentSequenceController`, `PolicyController` — qui appellent
    // tous `hasPermissionOnEstablishment()` — plantaient donc en 500,
    // pas seulement en excès de permissivité, pour tout utilisateur
    // d'exploitation réel. Bien plus sévère que documenté au moment de
    // la fermeture de M4-É11 ; corrigé par la même bascule sur
    // `PermissionChecker`, qui ne référence jamais cette méthode.

    #[Test]
    public function role_uses_uuid(): void
    {
        $this->assertContains(HasUuids::class, class_uses(Role::class));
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
    public function role_permissions_relation_returns_attached_slugs(): void
    {
        $role = Role::factory()->create();
        $perm1 = Permission::create(['slug' => 'users.view', 'name' => 'View users', 'group' => 'users', 'scope' => 'establishment']);
        $perm2 = Permission::create(['slug' => 'users.manage', 'name' => 'Manage users', 'group' => 'users', 'scope' => 'establishment']);

        $role->permissions()->attach([$perm1->id, $perm2->id]);

        $slugs = $role->permissions()->pluck('slug')->sort()->values()->all();
        $this->assertSame(['users.manage', 'users.view'], $slugs);
    }

    // ─── Permission ─────────────────────────────────────────────────────────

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
    public function user_role_uses_uuid(): void
    {
        // Corrigé (Chantier 26) : `UserRole` n'utilise délibérément
        // PAS `BelongsToTenant` — un rattachement porte l'un de trois
        // périmètres (`establishment_id`, `group_id`, ou aucun des
        // deux = plateforme, cf. contrainte CHECK
        // `user_roles_perimeter_check`, ADR-0032), jamais un tenant
        // établissement fixe unique comme le suppose ce trait.
        // L'isolation passe par la RLS + le filtrage explicite de
        // `PermissionChecker`, pas par ce mécanisme générique.
        $traits = class_uses(UserRole::class);
        $this->assertContains(HasUuids::class, $traits);
        $this->assertNotContains(BelongsToTenant::class, $traits);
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
