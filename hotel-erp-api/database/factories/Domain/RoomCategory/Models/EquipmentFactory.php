<?php

declare(strict_types=1);

namespace Database\Factories\Domain\RoomCategory\Models;

use App\Domain\RoomCategory\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'category' => fake()->randomElement([
                Equipment::CATEGORY_HOUSEKEEPING,
                Equipment::CATEGORY_ELECTRONICS,
                Equipment::CATEGORY_OTHER,
            ]),
            'icon' => fake()->optional()->word(),
        ];
    }

    public function housekeeping(): static
    {
        return $this->state(fn () => ['category' => Equipment::CATEGORY_HOUSEKEEPING]);
    }

    public function electronics(): static
    {
        return $this->state(fn () => ['category' => Equipment::CATEGORY_ELECTRONICS]);
    }
}
