<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleThreshold>
 */
class RoleThresholdFactory extends Factory
{
    protected $model = RoleThreshold::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'role_code' => fake()->randomElement(['admin', 'manager', 'reception', 'accountant', 'rate_manager']),
            'permission' => fake()->randomElement([
                'create_reservation', 'approve_refund', 'adjust_price',
                'cancel_booking', 'manage_inventory',
            ]),
            'resource_type' => null,
            'threshold_type' => RoleThreshold::THRESHOLD_AMOUNT,
            'threshold_value' => fake()->randomElement([1000.00, 5000.00, 10000.00, null]),
            'threshold_min' => null,
            'currency' => 'EUR',
            'context' => RoleThreshold::CONTEXT_PER_RESERVATION,
            'approval_required_above' => null,
            'status' => RoleThreshold::STATUS_ACTIVE,
            'conditions' => null,
        ];
    }

    public function refund(): static
    {
        return $this->state(fn () => [
            'permission' => 'approve_refund',
            'threshold_type' => RoleThreshold::THRESHOLD_AMOUNT,
            'threshold_value' => 5000.00,
            'approval_required_above' => 'admin',
        ]);
    }
}
