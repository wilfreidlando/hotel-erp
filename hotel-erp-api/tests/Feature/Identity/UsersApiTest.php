<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the users API (Module 4 — /users).
 *
 * Routes /api/v1/users/* were removed from api.php (A2 — no
 * ScopeToCurrentEstablishment). The establishment-scoped routes live
 * at /api/v1/establishment/users/* (api.establishment.php).
 *
 * These tests target the establishment surface and require a
 * user with an establishment membership.
 */
final class UsersApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->platformAdmin()->create();
        $this->establishment = Establishment::factory()->create();
        UserEstablishment::create([
            'user_id' => $this->admin->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'admin',
            'active' => true,
        ]);
    }

    #[Test]
    public function list_users_requires_authentication(): void
    {
        $this->getJson("/api/v1/establishment/users")
            ->assertUnauthorized();
    }

    #[Test]
    public function platform_admin_can_list_users(): void
    {
        User::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->getJson("/api/v1/establishment/users");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'email', 'name', 'locale',
                        'is_platform_admin', 'mfa_enabled',
                    ],
                ],
            ]);
    }

    #[Test]
    public function platform_admin_can_create_a_user(): void
    {
        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->postJson("/api/v1/establishment/users", [
                'email' => 'new.user@example.com',
                'name' => 'New User',
                'password' => 'Strong-pass-1234!',
                'locale' => 'fr',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'new.user@example.com')
            ->assertJsonPath('data.name', 'New User');

        $this->assertDatabaseHas('users', [
            'email' => 'new.user@example.com',
            'name' => 'New User',
        ]);
    }

    #[Test]
    public function create_user_validates_email_uniqueness(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->postJson("/api/v1/establishment/users", [
                'email' => 'existing@example.com',
                'name' => 'Dup',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function create_user_validates_required_fields(): void
    {
        $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->postJson("/api/v1/establishment/users", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'name']);
    }

    #[Test]
    public function platform_admin_can_show_a_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->getJson("/api/v1/establishment/users/{$user->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    #[Test]
    public function platform_admin_can_update_a_user(): void
    {
        $user = User::factory()->create(['name' => 'Old']);

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->patchJson("/api/v1/establishment/users/{$user->id}", [
                'name' => 'New Name',
            ]);

        $response->assertOk()->assertJsonPath('data.name', 'New Name');
    }

    #[Test]
    public function platform_admin_can_delete_a_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->deleteJson("/api/v1/establishment/users/{$user->id}");

        $response->assertNoContent();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    #[Test]
    public function user_cannot_delete_self(): void
    {
        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->deleteJson("/api/v1/establishment/users/{$this->admin->id}");

        $response->assertForbidden();
    }

    #[Test]
    public function me_endpoint_returns_authenticated_user(): void
    {
        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->getJson('/api/v1/establishment/users/me');

        $response->assertOk()
            ->assertJsonPath('data.id', $this->admin->id);
    }

    // ─── Roles ────────────────────────────────────────────────────────────

    #[Test]
    public function list_roles_returns_catalogue(): void
    {
        Role::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->getJson('/api/v1/establishment/roles');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'slug', 'name', 'description', 'is_system', 'priority'],
                ],
            ]);
    }

    #[Test]
    public function show_role_returns_full_payload(): void
    {
        $role = Role::factory()->slug('manager')->create();

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Establishment-Id' => $this->establishment->id])
            ->getJson("/api/v1/establishment/roles/{$role->id}");

        $response->assertOk()
            ->assertJsonPath('data.slug', 'manager');
    }
}
