<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tax>
 */
class TaxFactory extends Factory
{
    protected $model = Tax::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement(['TVA', 'Taxe de séjour', 'Taxe locale', 'Service charge']) . ' ' . fake()->numerify('#.#%'),
            'code' => strtoupper(fake()->unique()->lexify('TAX???')),
            'type' => fake()->randomElement([Tax::TYPE_VAT, Tax::TYPE_TOURIST_TAX, Tax::TYPE_SERVICE_CHARGE, Tax::TYPE_LOCAL]),
            'rate' => fake()->randomFloat(4, 0.01, 0.25),
            'min_amount' => null,
            'max_amount' => null,
            'applies_to' => fake()->randomElement(['room_rate', 'total', 'food', 'beverage', 'extra']),
            'is_inclusive' => fake()->boolean(20),
            'status' => Tax::STATUS_ACTIVE,
            'effective_from' => null,
            'effective_until' => null,
        ];
    }

    public function vat(): static
    {
        return $this->state(fn () => [
            'name' => 'TVA',
            'code' => 'VAT',
            'type' => Tax::TYPE_VAT,
            'rate' => 0.2000,
            'applies_to' => 'total',
            'is_inclusive' => false,
        ]);
    }

    public function touristTax(): static
    {
        return $this->state(fn () => [
            'name' => 'Taxe de séjour',
            'code' => 'TOURIST_TAX',
            'type' => Tax::TYPE_TOURIST_TAX,
            'rate' => fake()->randomFloat(4, 0.01, 0.05),
            'applies_to' => 'room_rate',
            'is_inclusive' => false,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => Tax::STATUS_INACTIVE]);
    }
}
