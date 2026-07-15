<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RatePeriod>
 */
class RatePeriodFactory extends Factory
{
    protected $model = RatePeriod::class;

    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', '+1 month');
        $endDate = fake()->dateTimeBetween($startDate, '+6 months');

        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement(['Haute saison', 'Basse saison', 'Saison intermédiaire', 'Noël', 'Carnaval']),
            'code' => strtoupper(fake()->unique()->lexify('SEA???')),
            'season' => fake()->randomElement([RatePeriod::SEASON_HIGH, RatePeriod::SEASON_LOW, RatePeriod::SEASON_SHOULDER]),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'priority' => fake()->numberBetween(10, 100),
            'adjustment_percent' => fake()->randomFloat(2, -30.00, 50.00),
            'is_override' => false,
            'status' => RatePeriod::STATUS_ACTIVE,
            'day_of_week_override' => null,
        ];
    }

    public function highSeason(): static
    {
        return $this->state(fn () => [
            'name' => 'Haute saison',
            'code' => 'HIGH_SEASON',
            'season' => RatePeriod::SEASON_HIGH,
            'adjustment_percent' => 20.00,
            'priority' => 100,
        ]);
    }

    public function lowSeason(): static
    {
        return $this->state(fn () => [
            'name' => 'Basse saison',
            'code' => 'LOW_SEASON',
            'season' => RatePeriod::SEASON_LOW,
            'adjustment_percent' => -15.00,
            'priority' => 10,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => RatePeriod::STATUS_INACTIVE]);
    }
}
