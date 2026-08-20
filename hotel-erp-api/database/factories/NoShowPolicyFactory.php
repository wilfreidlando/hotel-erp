<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\NoShowPolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NoShowPolicy>
 */
class NoShowPolicyFactory extends Factory
{
    protected $model = NoShowPolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'NOSHOW_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['No-show 2h', 'No-show 4h', 'Strict no-show']),
            'description' => fake()->sentence(),
            'qualification_delay_hours' => fake()->randomElement([1, 2, 4, 6]),
            'penalty_type' => NoShowPolicy::PENALTY_FIRST_NIGHT,
            'penalty_value' => '0.00',
            'release_room_for_resale' => true,
            'is_active' => true,
        ];
    }
}
