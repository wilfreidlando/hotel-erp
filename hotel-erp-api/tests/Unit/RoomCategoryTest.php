<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use App\Domain\RoomCategory\Actions\CreateCategoryAction;
use App\Domain\RoomCategory\Actions\DeleteCategoryAction;
use App\Domain\RoomCategory\Actions\Inputs\CreateCategoryInput;
use App\Domain\RoomCategory\Actions\UpdateCategoryAction;
use App\Domain\RoomCategory\Actions\Inputs\UpdateCategoryInput;
use App\Domain\RoomCategory\Models\Equipment;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RoomCategoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function create_category_action_creates_a_category(): void
    {
        // P0.1 fix: create the user and the UserEstablishment pivot
        // explicitly. The previous code relied on
        // $establishment->members()->first()->user but the
        // EstablishmentFactory does not seed a pivot by default, so
        // the chain returned null and the test crashed.
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $user->id,
            'establishment_id' => $establishment->id,
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($user);

        // Bind TenancyContext so CreateCategoryAction (which resolves
        // establishment_id from it) can find the current tenant.
        app(\App\Support\Tenancy\Contracts\TenancyContext::class)
            ->set($establishment->id, null, (string) $user->id);

        $input = new CreateCategoryInput(
            name: 'Deluxe Suite',
            description: 'Spacious deluxe suite',
            commercial_description: 'Our premium deluxe suite with city view',
            standard_capacity: 2,
            base_rate: 250.00,
            photos: null,
            status: RoomCategory::STATUS_ACTIVE,
            actor_id: 'system',
        );

        $action = new CreateCategoryAction();
        $category = $action->execute($input);

        $this->assertDatabaseHas('room_categories', [
            'id' => $category->id,
            'name' => 'Deluxe Suite',
            'standard_capacity' => 2,
            'base_rate' => '250.00',
            'status' => 'active',
        ]);
    }

    #[Test]
    public function update_category_action_updates_fields(): void
    {
        $category = RoomCategory::factory()->create();

        $input = new UpdateCategoryInput(
            name: 'Updated Name',
            description: null,
            commercial_description: null,
            standard_capacity: 4,
            base_rate: 300.00,
            photos: null,
            status: null,
            actor_id: 'system',
        );

        $action = new UpdateCategoryAction();
        $updated = $action->execute($category, $input);

        $this->assertEquals('Updated Name', $updated->name);
        $this->assertEquals(4, $updated->standard_capacity);
        $this->assertEquals('300.00', $updated->base_rate);
    }

    #[Test]
    public function delete_category_action_soft_deletes(): void
    {
        $category = RoomCategory::factory()->create();
        $id = $category->id;

        $action = new DeleteCategoryAction();
        $result = $action->execute($category, 'system');

        $this->assertTrue($result);
        $this->assertSoftDeleted('room_categories', ['id' => $id]);
    }

    #[Test]
    public function room_category_belongs_to_establishment(): void
    {
        $establishment = Establishment::factory()->create();
        $category = RoomCategory::factory()->create(['establishment_id' => $establishment->id]);

        $this->assertEquals($establishment->id, $category->establishment->id);
    }

    #[Test]
    public function room_category_can_have_equipment(): void
    {
        $category = RoomCategory::factory()->create();
        $equipment = Equipment::factory()->count(3)->create();

        $category->attachEquipment($equipment->pluck('id'));

        $this->assertCount(3, $category->fresh()->equipment);
    }

    #[Test]
    public function room_category_can_have_photos(): void
    {
        $category = RoomCategory::factory()->create();
        $photo = RoomCategoryPhoto::factory()->create([
            'room_category_id' => $category->id,
            'establishment_id' => $category->establishment_id,
            'display_order' => 1,
        ]);

        $count = \App\Domain\RoomCategory\Models\RoomCategoryPhoto::query()
            ->where('room_category_id', $category->id)
            ->count();
        $this->assertSame(1, $count);
        $this->assertEquals(1, $photo->display_order);
    }

    #[Test]
    public function is_active_returns_correct_boolean(): void
    {
        $active = RoomCategory::factory()->create(['status' => RoomCategory::STATUS_ACTIVE]);
        $inactive = RoomCategory::factory()->create(['status' => RoomCategory::STATUS_INACTIVE]);

        $this->assertTrue($active->isActive());
        $this->assertFalse($inactive->isActive());
    }
}
