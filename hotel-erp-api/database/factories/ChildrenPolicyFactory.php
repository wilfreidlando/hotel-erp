<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\ChildrenPolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChildrenPolicy>
 */
class ChildrenPolicyFactory extends Factory
{
    protected $model = ChildrenPolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'CHILD_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['Enfants <4 gratuits', 'Politique enfants standard']),
            'description' => fake()->sentence(),
            'free_age_threshold' => 4,
            'child_age_max' => 12,
            'child_rate_percent' => '50.00',
            'max_extra_beds_per_room' => 2,
            'extra_bed_cost' => '25.00',
            'is_active' => true,
        ];
    }
}
