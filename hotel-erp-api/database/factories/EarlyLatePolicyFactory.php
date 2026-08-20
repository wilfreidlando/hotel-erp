<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EarlyLatePolicy>
 */
class EarlyLatePolicyFactory extends Factory
{
    protected $model = EarlyLatePolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'EARLY_LATE_'.fake()->unique()->bothify('???###'),
            'name' => 'Politique early/late',
            'description' => fake()->sentence(),
            'standard_checkin_time' => '15:00',
            'standard_checkout_time' => '11:00',
            'early_checkin_grace_hours' => 3,
            'early_checkin_fee' => '0.00',
            'late_checkout_grace_hours' => 2,
            'late_checkout_fee_per_hour' => '0.00',
            'late_checkout_fee_percent' => '0.00',
            'is_active' => true,
        ];
    }
}
