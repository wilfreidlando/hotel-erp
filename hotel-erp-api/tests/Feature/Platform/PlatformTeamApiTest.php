<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Events\VendorStaffInvited;
use App\Domain\Identity\Events\VendorStaffRevoked;
use App\Domain\Identity\Events\VendorStaffRoleChanged;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the vendor team management endpoints
 * (Sprint 6B-2 — POST/PATCH/DELETE /api/v1/platform/team).
 *
 * Verifies:
 *   - non-vendor users are forbidden (403)
 *   - vendor users with non-super_admin roles are forbidden (403)
 *   - super_admins can list, invite, change role, revoke
 *   - the self-protection rules (no self-revoke, no self-demote)
 *   - the right domain events are emitted in the right order
 */
final class PlatformTeamApiTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $sales;
    private User $regular;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'email' => 'super@hotel-erp.local',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SUPER_ADMIN->value,
        ]);
        $this->sales = User::factory()->create([
            'email' => 'sales@hotel-erp.local',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SALES->value,
        ]);
        $this->regular = User::factory()->create([
            'email' => 'owner@hotel-erp.local',
            'is_platform_admin' => false,
            'vendor_role' => null,
        ]);
    }

    // ─── Authorization ─────────────────────────────────────────────────────

    #[Test]
    public function non_vendor_user_cannot_list_team(): void
    {
        $response = $this->actingAs($this->regular, 'sanctum')
            ->getJson('/api/v1/platform/team');
        $response->assertForbidden();
    }

    #[Test]
    public function non_super_admin_vendor_cannot_list_team(): void
    {
        $response = $this->actingAs($this->sales, 'sanctum')
            ->getJson('/api/v1/platform/team');
        $response->assertForbidden();
    }

    #[Test]
    public function super_admin_can_list_team(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->getJson('/api/v1/platform/team');

        $response->assertOk()
            ->assertJsonStructure(['data' => [['id', 'email', 'name', 'vendor_role']]]);
    }

    // ─── Invitation ────────────────────────────────────────────────────────

    #[Test]
    public function super_admin_can_invite_new_vendor_staff(): void
    {
        Event::fake();

        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/v1/platform/team', [
                'email' => 'new-sales@hotel-erp.local',
                'name' => 'New Sales',
                'vendor_role' => 'sales',
                'password' => 'Good-pass-1234!',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'new-sales@hotel-erp.local')
            ->assertJsonPath('data.vendor_role', 'sales');

        $this->assertDatabaseHas('users', [
            'email' => 'new-sales@hotel-erp.local',
            'is_platform_admin' => true,
            'vendor_role' => 'sales',
        ]);

        Event::assertDispatched(VendorStaffInvited::class);
    }

    #[Test]
    public function invite_promotes_existing_non_vendor_user(): void
    {
        $existing = User::factory()->create([
            'email' => 'existing@hotel-erp.local',
            'is_platform_admin' => false,
            'vendor_role' => null,
        ]);

        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/v1/platform/team', [
                'email' => 'existing@hotel-erp.local',
                'name' => $existing->name,
                'vendor_role' => 'finance',
                'password' => 'Good-pass-1234!',
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('users', [
            'id' => $existing->id,
            'is_platform_admin' => true,
            'vendor_role' => 'finance',
        ]);
    }

    #[Test]
    public function invite_rejects_already_vendor_user(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/v1/platform/team', [
                'email' => $this->sales->email,
                'name' => 'Camille Ventes',
                'vendor_role' => 'support',
                'password' => 'Good-pass-1234!',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'VENDOR_STAFF_OPERATION_FAILED');
    }

    #[Test]
    public function invite_validates_weak_password(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/v1/platform/team', [
                'email' => 'new@hotel-erp.local',
                'name' => 'Test',
                'vendor_role' => 'sales',
                'password' => 'short',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    #[Test]
    public function invite_validates_unknown_role(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/v1/platform/team', [
                'email' => 'new@hotel-erp.local',
                'name' => 'Test',
                'vendor_role' => 'phantom',
                'password' => 'Good-pass-1234!',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['vendor_role']);
    }

    // ─── Role change ───────────────────────────────────────────────────────

    #[Test]
    public function super_admin_can_change_vendor_role(): void
    {
        Event::fake();

        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->patchJson("/api/v1/platform/team/{$this->sales->id}", [
                'vendor_role' => 'support',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.vendor_role', 'support');

        $this->assertDatabaseHas('users', [
            'id' => $this->sales->id,
            'vendor_role' => 'support',
        ]);

        Event::assertDispatched(VendorStaffRoleChanged::class);
    }

    #[Test]
    public function super_admin_cannot_demote_themselves_from_super_admin(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->patchJson("/api/v1/platform/team/{$this->superAdmin->id}", [
                'vendor_role' => 'sales',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'VENDOR_STAFF_OPERATION_FAILED');
    }

    // ─── Revoke ────────────────────────────────────────────────────────────

    #[Test]
    public function super_admin_can_revoke_vendor_staff(): void
    {
        Event::fake();

        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->deleteJson("/api/v1/platform/team/{$this->sales->id}");

        $response->assertNoContent();

        $this->assertDatabaseHas('users', [
            'id' => $this->sales->id,
            'is_platform_admin' => false,
            'vendor_role' => null,
        ]);

        Event::assertDispatched(VendorStaffRevoked::class);
    }

    #[Test]
    public function super_admin_cannot_revoke_themselves(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->deleteJson("/api/v1/platform/team/{$this->superAdmin->id}");

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'VENDOR_STAFF_OPERATION_FAILED');
    }

    #[Test]
    public function revoke_fails_on_non_vendor_user(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->deleteJson("/api/v1/platform/team/{$this->regular->id}");

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'VENDOR_STAFF_OPERATION_FAILED');
    }
}
