<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\PaymentMethod;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => PaymentMethod::CODE_CASH,
            'name' => 'Espèces',
            'description' => fake()->sentence(),
            'is_active' => true,
            'is_default' => false,
            'display_order' => 1,
            'settings' => null,
        ];
    }

    public function cash(): static
    {
        return $this->state(fn () => [
            'code' => PaymentMethod::CODE_CASH,
            'name' => 'Espèces',
            'is_default' => true,
            'display_order' => 1,
        ]);
    }

    public function card(): static
    {
        return $this->state(fn () => [
            'code' => PaymentMethod::CODE_CARD,
            'name' => 'Carte bancaire',
            'is_default' => false,
            'display_order' => 2,
        ]);
    }
}
