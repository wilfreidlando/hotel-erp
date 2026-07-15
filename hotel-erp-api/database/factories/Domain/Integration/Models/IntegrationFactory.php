<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Integration\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationStatus;
use App\Domain\Integration\Models\IntegrationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for {@see Integration}.
 *
 * Resolved by Laravel via the model namespace convention:
 *   App\Domain\Integration\Models\Integration
 *     -> Database\Factories\Domain\Integration\Models\IntegrationFactory
 *
 * @extends Factory<Integration>
 */
class IntegrationFactory extends Factory
{
    protected $model = Integration::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'type' => IntegrationType::GENERIC,
            'status' => IntegrationStatus::PENDING,
            'name' => fake()->company() . ' Integration',
            'description' => fake()->sentence(),
            'endpoint_url' => fake()->url(),
            'metadata' => null,
            'last_tested_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => IntegrationStatus::ACTIVE,
            'last_tested_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => IntegrationStatus::FAILED,
            'last_tested_at' => now(),
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn () => [
            'status' => IntegrationStatus::DISABLED,
        ]);
    }

    public function stripe(): static
    {
        return $this->state(fn () => [
            'type' => IntegrationType::PAYMENT_STRIPE,
            'name' => 'Stripe Payment Gateway',
        ]);
    }

    public function paypal(): static
    {
        return $this->state(fn () => [
            'type' => IntegrationType::PAYMENT_PAYPAL,
            'name' => 'PayPal',
        ]);
    }

    public function salto(): static
    {
        return $this->state(fn () => [
            'type' => IntegrationType::SMARTLOCK_SALTO,
            'name' => 'Salto KS',
        ]);
    }

    public function onity(): static
    {
        return $this->state(fn () => [
            'type' => IntegrationType::SMARTLOCK_ONITY,
            'name' => 'Onity',
        ]);
    }
}
