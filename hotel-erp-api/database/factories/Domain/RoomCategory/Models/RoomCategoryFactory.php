<?php

declare(strict_types=1);

namespace Database\Factories\Domain\RoomCategory\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomCategory>
 */
class RoomCategoryFactory extends Factory
{
    protected $model = RoomCategory::class;

    public function definition(): array
    {
        $names = ['Standard', 'Superior', 'Deluxe', 'Junior Suite', 'Suite', 'Family Room', 'Executive'];

        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement($names) . ' ' . fake()->numberBetween(100, 999),
            'description' => fake()->optional()->paragraph(2),
            'commercial_description' => fake()->optional()->paragraph(3),
            'standard_capacity' => fake()->numberBetween(1, 6),
            'base_rate' => fake()->randomFloat(2, 40, 800),
            'photos' => null,
            'status' => RoomCategory::STATUS_ACTIVE,
            'lamport_seq' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => RoomCategory::STATUS_INACTIVE]);
    }
}
