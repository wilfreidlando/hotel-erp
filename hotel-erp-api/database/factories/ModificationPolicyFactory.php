<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\ModificationPolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModificationPolicy>
 */
class ModificationPolicyFactory extends Factory
{
    protected $model = ModificationPolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'MODIF_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['Modif flexible', 'Modif stricte', 'Aucune modif']),
            'description' => fake()->sentence(),
            'allow_date_change' => true,
            'allow_room_change' => true,
            'allow_category_change' => true,
            'fee_on_modification' => false,
            'modification_fee' => '0.00',
            'min_hours_before_checkin' => 24,
            'is_active' => true,
        ];
    }
}
