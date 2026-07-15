<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    protected $model = Currency::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => fake()->randomElement(['EUR', 'USD', 'GBP', 'XAF', 'BRL']),
            'name' => fake()->randomElement(['Euro', 'US Dollar', 'British Pound', 'Franc CFA', 'Brazilian Real']),
            'symbol' => fake()->randomElement(['€', '$', '£', 'XAF', 'R$']),
            'decimal_places' => 2,
            'decimal_separator' => ',',
            'thousands_separator' => ' ',
            'symbol_position' => 'before',
            'exchange_rate_to_base' => null,
            'base_currency' => null,
            'is_base' => false,
            'status' => Currency::STATUS_ACTIVE,
        ];
    }

    public function eur(): static
    {
        return $this->state(fn () => [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
            'is_base' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => Currency::STATUS_INACTIVE]);
    }
}
