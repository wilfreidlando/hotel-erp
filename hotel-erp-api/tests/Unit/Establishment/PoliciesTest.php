<?php

declare(strict_types=1);

namespace Tests\Unit\Establishment;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Establishment\Policies\BrandPolicy;
use App\Domain\Establishment\Policies\DepartmentPolicy;
use App\Domain\Establishment\Policies\EstablishmentPolicy;
use App\Domain\Establishment\Policies\GroupPolicy;
use App\Domain\Establishment\Policies\TerminalPolicy;
use App\Domain\Establishment\Policies\UserEstablishmentPolicy;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Services\PermissionChecker;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Policy unit tests — verify the authorization rules for each
 * entity in the Establishment bounded context.
 *
 * Tests use real database (RefreshDatabase) because the policies
 * query the user_establishment pivot for membership/role checks.
 */
final class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    // ─── EstablishmentPolicy ─────────────────────────────────────────────────
    //
    // Corrigé le 21 août 2026 (audit sécurité portail groupe) :
    // `EstablishmentController` n'est monté que sous `routes/api.group.php`
    // (préfixe `group/establishments`) — la policy vérifie donc une
    // permission groupe (`group.establishment.*`), jamais une
    // habilitation établissement legacy. Les anciens tests
    // (`member_can_view_establishment`, `admin_role_can_update_establishment`)
    // vérifiaient le comportement BUGUÉ (une habilitation
    // `user_establishment` donnait accès à la policy groupe, ce qui n'a
    // aucun sens : un rôle groupe n'accorde et ne reçoit jamais de droit
    // d'exploitation — P4). Remplacés ci-dessous par les tests du
    // comportement corrigé.

    private function grantGroupRole(User $user, string $groupId, GroupRole $role): void
    {
        $roleModel = Role::query()
            ->where('slug', $role->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $roleModel->id,
            'group_id' => $groupId,
            'granted_at' => now(),
        ]);
    }

    #[Test]
    public function platform_admin_can_do_anything_on_establishment(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $est = Establishment::factory()->create();

        $policy = new EstablishmentPolicy(new PermissionChecker());

        $this->assertTrue($policy->view($admin, $est));
        $this->assertTrue($policy->update($admin, $est));
        $this->assertTrue($policy->delete($admin, $est));
        $this->assertTrue($policy->manage($admin, $est));
    }

    #[Test]
    public function non_member_cannot_view_establishment(): void
    {
        $user = User::factory()->create();
        $est = Establishment::factory()->create();
        $policy = new EstablishmentPolicy(new PermissionChecker());

        $this->assertFalse($policy->view($user, $est));
    }

    #[Test]
    public function establishment_habilitation_alone_never_grants_group_policy_access(): void
    {
        // P4 — non-transitivité : une habilitation d'exploitation
        // (user_establishment) n'accorde JAMAIS de droit au niveau
        // groupe, quel que soit le rôle établissement détenu.
        $user = User::factory()->create();
        $est = Establishment::factory()->create();
        UserEstablishment::factory()->admin()->create([
            'user_id' => $user->id,
            'establishment_id' => $est->id,
        ]);

        $policy = new EstablishmentPolicy(new PermissionChecker());

        $this->assertFalse($policy->view($user, $est));
        $this->assertFalse($policy->update($user, $est));
        $this->assertFalse($policy->delete($user, $est));
    }

    #[Test]
    public function group_member_with_read_permission_can_view_their_own_establishment(): void
    {
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $group = Group::factory()->create();
        $est = Establishment::factory()->create(['group_id' => $group->id]);

        // Lecteur consolidé : GROUP_ESTABLISHMENT_READ, mais aucun
        // droit de modification — c'est exactement le cas cité par
        // l'audit (un lecteur consolidé légitime, sans la moindre
        // habilitation d'exploitation, doit pouvoir ouvrir le détail
        // d'un établissement de SON PROPRE groupe).
        $reader = User::factory()->create();
        $this->grantGroupRole($reader, $group->id, GroupRole::GROUP_AUDITOR);

        $policy = new EstablishmentPolicy(new PermissionChecker());

        $this->assertTrue($policy->view($reader, $est));
        $this->assertFalse($policy->update($reader, $est));
        $this->assertFalse($policy->delete($reader, $est));
    }

    #[Test]
    public function group_admin_can_create_update_and_archive_within_their_group(): void
    {
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $group = Group::factory()->create();
        $est = Establishment::factory()->create(['group_id' => $group->id]);

        $admin = User::factory()->create();
        $this->grantGroupRole($admin, $group->id, GroupRole::GROUP_ADMIN);

        $policy = new EstablishmentPolicy(new PermissionChecker());

        $this->assertTrue($policy->create($admin, $group->id));
        $this->assertTrue($policy->view($admin, $est));
        $this->assertTrue($policy->update($admin, $est));
        $this->assertTrue($policy->delete($admin, $est));
    }

    #[Test]
    public function group_member_cannot_touch_an_establishment_of_another_group(): void
    {
        // Cloisonnement inter-groupes — un responsable de groupe A ne
        // doit jamais pouvoir agir sur un établissement du groupe B,
        // même en détenant le rôle le plus élevé dans son propre
        // groupe.
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $groupA = Group::factory()->create();
        $groupB = Group::factory()->create();
        $estB = Establishment::factory()->create(['group_id' => $groupB->id]);

        $adminA = User::factory()->create();
        $this->grantGroupRole($adminA, $groupA->id, GroupRole::GROUP_ADMIN);

        $policy = new EstablishmentPolicy(new PermissionChecker());

        $this->assertFalse($policy->view($adminA, $estB));
        $this->assertFalse($policy->update($adminA, $estB));
        $this->assertFalse($policy->delete($adminA, $estB));
        $this->assertFalse($policy->create($adminA, $groupB->id));
    }

    // ─── GroupPolicy ─────────────────────────────────────────────────────────

    #[Test]
    public function only_platform_admin_can_view_groups(): void
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $admin = User::factory()->platformAdmin()->create();

        $policy = new GroupPolicy();

        $this->assertTrue($policy->viewAny($admin));
        $this->assertFalse($policy->viewAny($user));

        $this->assertTrue($policy->view($admin, $group));
        $this->assertFalse($policy->view($user, $group));
    }

    // ─── BrandPolicy ─────────────────────────────────────────────────────────

    #[Test]
    public function only_platform_admin_can_create_or_update_brand(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->platformAdmin()->create();
        $brand = Brand::factory()->create();

        $policy = new BrandPolicy(new PermissionChecker());

        $this->assertTrue($policy->create($admin));
        $this->assertFalse($policy->create($user));
        $this->assertTrue($policy->update($admin, $brand));
        $this->assertFalse($policy->update($user, $brand));
    }

    #[Test]
    public function any_authenticated_user_can_view_brands_list(): void
    {
        $user = User::factory()->create();
        $policy = new BrandPolicy(new PermissionChecker());
        $this->assertTrue($policy->viewAny($user));
    }

    // ─── DepartmentPolicy ────────────────────────────────────────────────────

    #[Test]
    public function department_admin_can_update_but_member_cannot(): void
    {
        $est = Establishment::factory()->create();
        $admin = User::factory()->create();
        $reception = User::factory()->create();

        UserEstablishment::factory()->admin()->create([
            'user_id' => $admin->id, 'establishment_id' => $est->id,
        ]);
        UserEstablishment::factory()->create([
            'user_id' => $reception->id, 'establishment_id' => $est->id,
            'role' => 'reception', 'active' => true,
        ]);

        $dept = Department::factory()->for($est)->create();
        $policy = new DepartmentPolicy();

        $this->assertTrue($policy->update($admin, $dept));
        $this->assertFalse($policy->update($reception, $dept));
    }

    // ─── TerminalPolicy ──────────────────────────────────────────────────────

    #[Test]
    public function terminal_revoke_requires_admin_role(): void
    {
        $est = Establishment::factory()->create();
        $admin = User::factory()->create();
        $reception = User::factory()->create();

        UserEstablishment::factory()->admin()->create([
            'user_id' => $admin->id, 'establishment_id' => $est->id,
        ]);
        UserEstablishment::factory()->create([
            'user_id' => $reception->id, 'establishment_id' => $est->id,
            'role' => 'reception', 'active' => true,
        ]);

        $terminal = Terminal::factory()->for($est)->create();
        $policy = new TerminalPolicy();

        $this->assertTrue($policy->revoke($admin, $terminal));
        $this->assertFalse($policy->revoke($reception, $terminal));
    }

    #[Test]
    public function terminal_view_is_open_to_any_member_of_establishment(): void
    {
        $est = Establishment::factory()->create();
        $user = User::factory()->create();
        $terminal = Terminal::factory()->for($est)->create();

        UserEstablishment::factory()->create([
            'user_id' => $user->id, 'establishment_id' => $est->id,
            'role' => 'reception', 'active' => true,
        ]);

        $policy = new TerminalPolicy();

        $this->assertTrue($policy->view($user, $terminal));
    }

    // ─── UserEstablishmentPolicy ─────────────────────────────────────────────

    #[Test]
    public function authenticated_user_can_attach_and_detach(): void
    {
        $user = User::factory()->create();
        $policy = new UserEstablishmentPolicy();

        $this->assertTrue($policy->attach($user));
        $this->assertTrue($policy->detach($user));
    }
}
