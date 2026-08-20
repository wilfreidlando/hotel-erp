<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\DamageDepositPolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DamageDepositPolicy>
 */
class DamageDepositFactory extends Factory
{
    protected $model = DamageDepositPolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'DEPOSIT_'.fake()->unique()->bothify('???###'),
            'name' => 'Caution standard',
            'description' => fake()->sentence(),
            'standard_deposit' => '200.00',
            'withholding_procedure_days' => 7,
            'require_damage_report' => true,
            'photo_evidence_required' => true,
            'is_active' => true,
        ];
    }
}
