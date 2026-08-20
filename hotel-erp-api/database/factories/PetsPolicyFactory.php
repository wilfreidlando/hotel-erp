<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\PetsPolicy;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetsPolicy>
 */
class PetsPolicyFactory extends Factory
{
    protected $model = PetsPolicy::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'PETS_'.fake()->unique()->bothify('???###'),
            'name' => fake()->randomElement(['Animaux acceptés', 'Pas d\'animaux', 'Chiens uniquement <10kg']),
            'description' => fake()->sentence(),
            'pets_allowed' => true,
            'pet_supplement' => '15.00',
            'pet_deposit' => '100.00',
            'max_pets_per_room' => 2,
            'max_pet_weight_kg' => '15.00',
            'eligible_categories' => null,
            'is_active' => true,
        ];
    }

    public function notAllowed(): static
    {
        return $this->state(fn () => [
            'pets_allowed' => false,
            'pet_supplement' => '0.00',
            'pet_deposit' => '0.00',
        ]);
    }
}
