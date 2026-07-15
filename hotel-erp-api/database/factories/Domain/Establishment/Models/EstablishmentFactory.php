<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for {@see Establishment}.
 *
 * @extends Factory<Establishment>
 */
class EstablishmentFactory extends Factory
{
    protected $model = Establishment::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'name' => 'Hôtel ' . fake()->company(),
            'legal_name' => fake()->company() . ' SAS',
            'tax_id' => fake()->numerify('##############'),
            'country_code' => fake()->randomElement(['FR', 'CM', 'DE', 'ES', 'US', 'BR']),
            'timezone' => 'UTC',
            'currency' => 'XAF',
            'star_rating' => fake()->numberBetween(2, 5),
            'category' => 'hotel',
            'status' => Establishment::STATUS_ACTIVE,
            'address' => [
                'street' => fake()->streetAddress(),
                'city' => fake()->city(),
                'postal_code' => fake()->postcode(),
                'country' => 'FR',
            ],
            'coordinates' => [
                'lat' => fake()->latitude(),
                'lng' => fake()->longitude(),
            ],
            'check_in_time' => '15:00',
            'check_out_time' => '11:00',
        ];
    }

    public function paused(): static
    {
        return $this->state(fn () => ['status' => Establishment::STATUS_PAUSED]);
    }
}
