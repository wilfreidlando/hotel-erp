<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\AgePolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgePolicy>
 */
class AgePolicyFactory extends Factory
{
    protected $model = AgePolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'AGE_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['18+ pour réserver', 'Mineurs avec tuteur']),
            'description' => fake()->sentence(),
            'min_checkin_age' => 18,
            'min_sole_occupancy_age' => 18,
            'require_guardian_for_minors' => true,
            'is_active' => true,
        ];
    }
}
