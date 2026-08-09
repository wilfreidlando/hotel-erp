<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use App\Domain\RoomCategory\Models\Equipment;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RoomCategoryApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();

        // Create user + establishment + explicit pivot membership.
        // The previous code relied on $establishment->members()->first()->user,
        // but the EstablishmentFactory does not seed a UserEstablishment pivot
        // by default, so the chain returned null and the setUp crashed.
        $this->user = User::factory()->create();
        $this->establishment = Establishment::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $this->user->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'admin',
            'active' => true,
        ]);
    }

    #[Test]
    public function index_returns_room_categories(): void
    {
        RoomCategory::factory()->count(3)->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/room-categories');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'standard_capacity',
                        'base_rate',
                        'status',
                    ],
                ],
            ]);
    }

    #[Test]
    public function show_returns_single_category_with_relations(): void
    {
        $category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);
        Equipment::factory()->count(2)->create()->each(fn ($e) => $category->equipment()->attach($e->id));
        RoomCategoryPhoto::factory()->create(['room_category_id' => $category->id]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/establishment/room-categories/{$category->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.equipment_count', 2);
    }

    #[Test]
    public function store_creates_new_category(): void
    {
        $payload = [
            'name' => 'Suite Presidentielle',
            'description' => 'Notre meilleure chambre',
            'commercial_description' => 'La plus belle vue de la ville',
            'standard_capacity' => 4,
            'base_rate' => 950.00,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/room-categories', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Suite Presidentielle')
            ->assertJsonPath('data.standard_capacity', 4);

        $this->assertDatabaseHas('room_categories', ['name' => 'Suite Presidentielle']);
    }

    #[Test]
    public function update_modifies_category(): void
    {
        $category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->patchJson("/api/v1/establishment/room-categories/{$category->id}", [
                'name' => 'Renamed Category',
                'base_rate' => 199.99,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Renamed Category')
            ->assertJsonPath('data.base_rate', 199.99);

        $this->assertDatabaseHas('room_categories', [
            'id' => $category->id,
            'name' => 'Renamed Category',
        ]);
    }

    #[Test]
    public function destroy_soft_deletes_category(): void
    {
        $category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/establishment/room-categories/{$category->id}");

        $response->assertNoContent();

        $this->assertSoftDeleted('room_categories', ['id' => $category->id]);
    }

    #[Test]
    public function index_filters_by_status(): void
    {
        RoomCategory::factory()->create(['establishment_id' => $this->establishment->id, 'status' => 'active']);
        RoomCategory::factory()->create(['establishment_id' => $this->establishment->id, 'status' => 'inactive']);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/room-categories?status=active');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('active', $data[0]['status']);
    }

    #[Test]
    public function attach_equipment_syncs_to_category(): void
    {
        $category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);
        $equipment = Equipment::factory()->count(2)->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/room-categories/{$category->id}/equipment", [
                'equipment_ids' => $equipment->pluck('id')->all(),
            ]);

        $response->assertOk();
        $this->assertCount(2, $category->fresh()->equipment);
    }

    #[Test]
    public function store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/room-categories', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    #[Test]
    public function unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/v1/establishment/room-categories');

        $response->assertUnauthorized();
    }
}
