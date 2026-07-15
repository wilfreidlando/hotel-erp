<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Rate\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RatePlan>
 */
final class RatePlanFactory extends Factory
{
    protected $model = RatePlan::class;

    public function definition(): array
    {
        $validFrom = fake()->dateTimeBetween('-6 months', '+1 month');
        $validTo = (clone $validFrom)->modify('+1 year');

        return [
            'establishment_id' => Establishment::factory(),
            'code' => strtoupper(fake()->unique()->lexify('RATE_????')),
            'name' => fake()->randomElement([
                'Tarif public',
                'BAR',
                'Corporate',
                'Long séjour',
                'Promo week-end',
                'Early booking',
            ]),
            'type' => RatePlanType::PUBLIC->value,
            'base_rate' => fake()->randomFloat(2, 50, 600),
            'currency' => fake()->randomElement(['EUR', 'USD', 'XAF', 'GBP']),
            'valid_from' => $validFrom,
            'valid_to' => $validTo,
            'min_stay' => 1,
            'max_stay' => 30,
            'closed_to_arrival' => false,
            'closed_to_departure' => false,
            'min_advance_days' => 0,
            'max_advance_days' => 365,
            'restrictions' => [],
            'is_active' => true,
        ];
    }

    public function public(): static
    {
        return $this->state(fn () => [
            'type' => RatePlanType::PUBLIC->value,
            'code' => 'PUBLIC',
            'name' => 'Tarif public',
        ]);
    }

    public function bar(): static
    {
        return $this->state(fn () => [
            'type' => RatePlanType::BAR->value,
            'code' => 'BAR',
            'name' => 'Meilleur tarif disponible',
        ]);
    }

    public function corporate(): static
    {
        return $this->state(fn () => [
            'type' => RatePlanType::CORPORATE->value,
            'code' => 'CORP',
            'name' => 'Tarif entreprise',
            'is_active' => true,
        ]);
    }

    public function weekly(): static
    {
        return $this->state(fn () => [
            'type' => RatePlanType::WEEKLY->value,
            'code' => 'WEEKLY',
            'name' => 'Tarif séjour hebdomadaire',
            'min_stay' => 7,
        ]);
    }

    public function monthly(): static
    {
        return $this->state(fn () => [
            'type' => RatePlanType::MONTHLY->value,
            'code' => 'MONTHLY',
            'name' => 'Tarif séjour mensuel',
            'min_stay' => 28,
            'max_stay' => 90,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
