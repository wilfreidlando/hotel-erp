<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RatePlan>
 */
class RatePlanFactory extends Factory
{
    protected $model = RatePlan::class;

    public function definition(): array
    {
        return [
            'id' => UuidV7::fresh(),
            'establishment_id' => Establishment::factory(),
            'code' => strtoupper(fake()->unique()->lexify('RP???')),
            'name' => fake()->randomElement([
                'Best Available Rate',
                'Public Rate',
                'Corporate',
                'Weekly Rate',
                'Negotiated Rate',
            ]),
            'type' => RatePlanType::BAR->value,
            'base_rate' => fake()->randomFloat(2, 80, 500),
            'currency' => 'EUR',
            'valid_from' => '2026-01-01',
            'valid_to' => null,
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
        return $this->state(fn () => ['type' => RatePlanType::PUBLIC->value]);
    }

    public function bar(): static
    {
        return $this->state(fn () => ['type' => RatePlanType::BAR->value]);
    }

    public function corporate(): static
    {
        return $this->state(fn () => ['type' => RatePlanType::CORPORATE->value]);
    }
}
