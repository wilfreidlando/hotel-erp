<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    protected $model = Brand::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'name' => fake()->company() . ' Brand',
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'description' => fake()->sentence(),
            'charter' => [
                'logo_url' => fake()->imageUrl(200, 200, 'business'),
                'primary_color' => fake()->hexColor(),
                'secondary_color' => fake()->hexColor(),
                'service_standards' => [
                    'check_in_time' => '15:00',
                    'check_out_time' => '11:00',
                    'min_staff_per_guest' => 0.1,
                ],
            ],
            'status' => 'active',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => 'inactive']);
    }
}
