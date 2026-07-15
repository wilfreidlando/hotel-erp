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
use App\Domain\Identity\Models\User;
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

    #[Test]
    public function platform_admin_can_do_anything_on_establishment(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $est = Establishment::factory()->create();

        $policy = new EstablishmentPolicy();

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
        $policy = new EstablishmentPolicy();

        $this->assertFalse($policy->view($user, $est));
    }

    #[Test]
    public function member_can_view_establishment(): void
    {
        $user = User::factory()->create();
        $est = Establishment::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $user->id,
            'establishment_id' => $est->id,
            'role' => 'reception',
            'active' => true,
        ]);

        $policy = new EstablishmentPolicy();

        $this->assertTrue($policy->view($user, $est));
        $this->assertFalse($policy->update($user, $est));
    }

    #[Test]
    public function admin_role_can_update_establishment(): void
    {
        $user = User::factory()->create();
        $est = Establishment::factory()->create();
        UserEstablishment::factory()->admin()->create([
            'user_id' => $user->id,
            'establishment_id' => $est->id,
        ]);

        $policy = new EstablishmentPolicy();

        $this->assertTrue($policy->update($user, $est));
        $this->assertTrue($policy->delete($user, $est));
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

        $policy = new BrandPolicy();

        $this->assertTrue($policy->create($admin));
        $this->assertFalse($policy->create($user));
        $this->assertTrue($policy->update($admin, $brand));
        $this->assertFalse($policy->update($user, $brand));
    }

    #[Test]
    public function any_authenticated_user_can_view_brands_list(): void
    {
        $user = User::factory()->create();
        $policy = new BrandPolicy();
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
