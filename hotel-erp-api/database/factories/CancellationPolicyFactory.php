<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CancellationPolicy>
 */
class CancellationPolicyFactory extends Factory
{
    protected $model = CancellationPolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'CANCEL_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['Flexible 48h', 'Semi-flex 7j', 'Non-remboursable', 'Strict 14j']),
            'description' => fake()->sentence(),
            'free_cancellation_hours' => fake()->randomElement([24, 48, 72, 168]),
            'penalty_type' => fake()->randomElement([
                CancellationPolicy::PENALTY_NONE,
                CancellationPolicy::PENALTY_PERCENT,
                CancellationPolicy::PENALTY_FIXED,
                CancellationPolicy::PENALTY_NIGHTS,
            ]),
            'penalty_value' => '50.00',
            'is_refundable' => true,
            'is_active' => true,
        ];
    }

    public function flexible48h(): static
    {
        return $this->state(fn () => [
            'code' => 'FLEX_48H',
            'name' => 'Flexible 48h',
            'free_cancellation_hours' => 48,
            'penalty_type' => CancellationPolicy::PENALTY_PERCENT,
            'penalty_value' => '50.00',
            'is_refundable' => true,
        ]);
    }

    public function nonRefundable(): static
    {
        return $this->state(fn () => [
            'code' => 'NON_REFUND',
            'name' => 'Non-remboursable',
            'free_cancellation_hours' => 0,
            'penalty_type' => CancellationPolicy::PENALTY_NONE,
            'penalty_value' => '0.00',
            'is_refundable' => false,
        ]);
    }
}
