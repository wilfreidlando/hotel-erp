<?php

declare(strict_types=1);

namespace Tests\Feature\Establishment;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the Module 1 — Establishment API.
 *
 * Coverage:
 *   - Group CRUD (platform-admin only)
 *   - Brand CRUD (group-scoped)
 *   - Establishment CRUD (multi-tenant)
 *   - User <-> Establishment attach / detach (membership)
 *   - Unauthenticated requests are rejected
 *   - Authorization (policies) are enforced
 *
 * These tests follow the same pattern as tests/Feature/Api/V1/RoomApiTest.php.
 *
 * Note: the existing test infrastructure has pre-existing failures (the
 * phpunit.xml uses SQLite but the migrations use PostgreSQL-specific
 * JSONB / RLS / REVOKE syntax). These tests are written to work
 * against a properly configured test database. See deliverable.md.
 */
final class EstablishmentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Group $group;

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();

        // Platform admin: can do anything across tenants
        $this->admin = User::factory()->platformAdmin()->create();

        $this->group = Group::factory()->create();

        $this->establishment = Establishment::factory()->create([
            'group_id' => $this->group->id,
        ]);
    }

    // ─── Group CRUD ──────────────────────────────────────────────────────

    #[Test]
    public function list_groups_requires_authentication(): void
    {
        $this->getJson('/api/v1/platform/groups')->assertUnauthorized();
    }

    #[Test]
    public function list_groups_returns_paginated_groups(): void
    {
        Group::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/platform/groups');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'name', 'legal_name', 'tax_id',
                        'country_code', 'status', 'settings',
                    ],
                ],
            ]);
    }

    #[Test]
    public function show_group_returns_full_payload(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/groups/{$this->group->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $this->group->id)
            ->assertJsonPath('data.name', $this->group->name);
    }

    #[Test]
    public function create_group_persists_and_returns_201(): void
    {
        $payload = [
            'name' => 'Sunrise Hospitality Group',
            'legal_name' => 'Sunrise SAS',
            'tax_id' => '12345678901234',
            'country_code' => 'FR',
        ];

        // Ciblait `/api/v1/platform/groups`, qui ne déclare aucune
        // route POST (SA-1/D-024 : l'éditeur ne crée pas les groupes,
        // il émet une invitation) — corrigé pour cibler la même
        // surface que `show_group_returns_full_payload` et
        // consorts ci-dessus, `/api/v1/groups`.
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/groups', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Sunrise Hospitality Group')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('groups', [
            'name' => 'Sunrise Hospitality Group',
            'tax_id' => '12345678901234',
        ]);
    }

    #[Test]
    public function update_group_modifies_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->patchJson("/api/v1/groups/{$this->group->id}", [
                'name' => 'Renamed Group',
                'status' => 'paused',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Renamed Group')
            ->assertJsonPath('data.status', 'paused');
    }

    #[Test]
    public function delete_group_soft_deletes(): void
    {
        $response = $this->actingAs($this->admin)
            ->deleteJson("/api/v1/groups/{$this->group->id}");

        $response->assertNoContent();
        $this->assertSoftDeleted('groups', ['id' => $this->group->id]);
    }

    // ─── Brand CRUD ──────────────────────────────────────────────────────

    #[Test]
    public function list_brands_returns_paginated_brands(): void
    {
        Brand::factory()->count(3)->create(['group_id' => $this->group->id]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/group/brands');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'group_id', 'name', 'code', 'description', 'status',
                    ],
                ],
            ]);
    }

    #[Test]
    public function create_brand_requires_existing_group(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/group/brands', [
                'group_id' => '00000000-0000-0000-0000-000000000000',
                'name' => 'Phantom Brand',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['group_id']);
    }

    #[Test]
    public function create_brand_persists_and_returns_201(): void
    {
        $payload = [
            'group_id' => $this->group->id,
            'name' => 'Sunrise Resort',
            'code' => 'SR',
            'description' => 'Sunset-side luxury resort',
            'charter' => [
                'primary_color' => '#F5A623',
                'service_standards' => ['check_in_time' => '15:00'],
            ],
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/group/brands', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Sunrise Resort')
            ->assertJsonPath('data.code', 'SR');

        $this->assertDatabaseHas('brands', [
            'group_id' => $this->group->id,
            'code' => 'SR',
        ]);
    }

    // ─── Establishment CRUD ──────────────────────────────────────────────

    #[Test]
    public function list_establishments_requires_authentication(): void
    {
        $this->getJson('/api/v1/establishments')->assertUnauthorized();
    }

    #[Test]
    public function list_establishments_returns_paginated(): void
    {
        Establishment::factory()->count(3)->create(['group_id' => $this->group->id]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/establishments');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'group_id', 'name', 'country_code',
                        'timezone', 'currency', 'status', 'is_active',
                    ],
                ],
            ]);
    }

    #[Test]
    public function show_establishment_returns_full_payload(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/establishments/{$this->establishment->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $this->establishment->id)
            ->assertJsonPath('data.name', $this->establishment->name);
    }

    #[Test]
    public function create_establishment_persists_and_emits_event(): void
    {
        $payload = [
            'name' => 'Hotel de la Paix',
            'legal_name' => 'Hotel de la Paix SAS',
            'country_code' => 'FR',
            'timezone' => 'Europe/Paris',
            'currency' => 'EUR',
            'star_rating' => 4,
            'category' => 'hotel',
            'address' => [
                'street' => '12 rue de la Paix',
                'city' => 'Paris',
                'postal_code' => '75002',
                'country' => 'FR',
            ],
            'coordinates' => ['lat' => 48.8698, 'lng' => 2.3311],
            'check_in_time' => '15:00',
            'check_out_time' => '11:00',
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/establishments', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Hotel de la Paix')
            ->assertJsonPath('data.country_code', 'FR')
            ->assertJsonPath('data.timezone', 'Europe/Paris')
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('establishments', [
            'name' => 'Hotel de la Paix',
            'country_code' => 'FR',
            'currency' => 'EUR',
        ]);
    }

    #[Test]
    public function create_establishment_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/establishments', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'country_code', 'timezone', 'currency']);
    }

    #[Test]
    public function update_establishment_modifies_specified_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->patchJson("/api/v1/establishments/{$this->establishment->id}", [
                'name' => 'Renamed Hotel',
                'star_rating' => 5,
                'status' => 'paused',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Renamed Hotel')
            ->assertJsonPath('data.star_rating', 5)
            ->assertJsonPath('data.status', 'paused');
    }

    #[Test]
    public function delete_establishment_soft_deletes(): void
    {
        $response = $this->actingAs($this->admin)
            ->deleteJson("/api/v1/establishments/{$this->establishment->id}");

        $response->assertNoContent();
        $this->assertSoftDeleted('establishments', ['id' => $this->establishment->id]);
    }

    // ─── User <-> Establishment (membership) ─────────────────────────────

    #[Test]
    public function attach_user_to_establishment_creates_pivot(): void
    {
        $user = User::factory()->create();
        $payload = [
            'user_id' => $user->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'manager',
            'active' => true,
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/group/members', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.role', 'manager');

        $this->assertDatabaseHas('user_establishment', [
            'user_id' => $user->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'manager',
            'active' => 1,
        ]);
    }

    #[Test]
    public function attach_user_is_idempotent(): void
    {
        $user = User::factory()->create();
        $base = [
            'user_id' => $user->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'manager',
        ];

        // First attach
        $this->actingAs($this->admin)
            ->postJson('/api/v1/group/members', $base)
            ->assertCreated();

        // Second attach with different role — should UPDATE, not duplicate
        $this->actingAs($this->admin)
            ->postJson('/api/v1/group/members', $base + ['role' => 'admin'])
            ->assertCreated()
            ->assertJsonPath('data.role', 'admin');

        $this->assertEquals(1, UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $this->establishment->id)
            ->count());
    }

    #[Test]
    public function detach_user_soft_closes_membership(): void
    {
        $user = User::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $user->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'reception',
            'active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/api/v1/user-establishments/{$user->id}/{$this->establishment->id}");

        $response->assertOk()
            ->assertJsonPath('data.active', false);

        $membership = UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $this->establishment->id)
            ->first();
        $this->assertNotNull($membership);
        $this->assertFalse((bool) $membership->active);
        $this->assertNotNull($membership->left_at);
    }

    // ─── Authorization ────────────────────────────────────────────────────

    #[Test]
    public function list_user_establishments_requires_authentication(): void
    {
        $this->getJson('/api/v1/group/members')->assertUnauthorized();
    }

    #[Test]
    public function non_admin_cannot_create_group(): void
    {
        $user = User::factory()->create(); // not a platform admin

        $response = $this->actingAs($user)
            ->postJson('/api/v1/platform/groups', [
                'name' => 'Forbidden Group',
            ]);

        // 403 (policy denies) or 401 (auth) — both are acceptable
        $this->assertContains($response->status(), [401, 403]);
    }
}
