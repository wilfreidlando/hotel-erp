<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuaranteePolicy>
 */
class GuaranteePolicyFactory extends Factory
{
    protected $model = GuaranteePolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'GUAR_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['Garantie carte', 'Dépôt 30%', 'Empreinte CB', 'Aucune']),
            'description' => fake()->sentence(),
            'guarantee_type' => fake()->randomElement([
                GuaranteePolicy::TYPE_NONE,
                GuaranteePolicy::TYPE_DEPOSIT_PERCENT,
                GuaranteePolicy::TYPE_DEPOSIT_FIXED,
                GuaranteePolicy::TYPE_CARD_IMPRINT,
            ]),
            'amount_value' => '30.00',
            'take_guarantee_after_hours' => 24,
            'is_active' => true,
        ];
    }
}
