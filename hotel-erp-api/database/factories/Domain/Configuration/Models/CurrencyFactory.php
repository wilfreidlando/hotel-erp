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
        // Chantier 3 — M6-8bis/M6-8ter (D-027/D-032) : decimal_places
        // et rounding_increment sont des propriétés de la devise, pas
        // une constante — la définition par défaut portait `2` pour
        // toutes les devises y compris XAF, et pigeait `code`/`symbol`
        // dans deux tableaux non corrélés (un `code` EUR pouvait sortir
        // avec le `symbol` XAF). Corrigé : un seul tirage cohérent.
        $currency = fake()->randomElement([
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'decimal_places' => 2, 'rounding_increment' => null],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2, 'rounding_increment' => null],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'decimal_places' => 2, 'rounding_increment' => null],
            ['code' => 'XAF', 'name' => 'Franc CFA', 'symbol' => 'XAF', 'decimal_places' => 0, 'rounding_increment' => 25],
            ['code' => 'BRL', 'name' => 'Brazilian Real', 'symbol' => 'R$', 'decimal_places' => 2, 'rounding_increment' => null],
        ]);

        return [
            'establishment_id' => Establishment::factory(),
            'code' => $currency['code'],
            'name' => $currency['name'],
            'symbol' => $currency['symbol'],
            'decimal_places' => $currency['decimal_places'],
            'rounding_increment' => $currency['rounding_increment'],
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
            'decimal_places' => 2,
            'rounding_increment' => null,
            'is_base' => true,
        ]);
    }

    public function xaf(): static
    {
        return $this->state(fn () => [
            'code' => 'XAF',
            'name' => 'Franc CFA',
            'symbol' => 'XAF',
            'symbol_position' => 'after',
            'decimal_places' => 0,
            'rounding_increment' => 25,
            'is_base' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => Currency::STATUS_INACTIVE]);
    }
}
