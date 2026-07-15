<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company() . ' Hospitality Group',
            'legal_name' => fake()->company() . ' SAS',
            'tax_id' => fake()->numerify('##############'),
            'country_code' => fake()->randomElement(['FR', 'CM', 'DE', 'ES', 'US', 'BR']),
            'status' => 'active',
        ];
    }
}
