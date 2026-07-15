<?php

declare(strict_types=1);

namespace Database\Factories\Domain\RoomCategory\Models;

use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomCategoryPhoto>
 */
class RoomCategoryPhotoFactory extends Factory
{
    protected $model = RoomCategoryPhoto::class;

    public function definition(): array
    {
        return [
            'room_category_id' => RoomCategory::factory(),
            'establishment_id' => null, // set by caller or via BelongsToTenant creating hook
            's3_url' => fake()->imageUrl(1200, 800, 'rooms'),
            'display_order' => fake()->numberBetween(0, 10),
        ];
    }
}
