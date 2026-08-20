<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\PublicHoliday;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicHoliday>
 */
class PublicHolidayFactory extends Factory
{
    protected $model = PublicHoliday::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'date' => fake()->dateTimeBetween('now', '+1 year'),
            'name' => fake()->randomElement(['Noël', 'Jour de l\'an', 'Pâques', 'Fête nationale', 'Ascension']),
            'country_code' => 'FR',
            'is_recurring' => fake()->boolean(),
            'surcharge_percent' => '20.00',
        ];
    }
}
