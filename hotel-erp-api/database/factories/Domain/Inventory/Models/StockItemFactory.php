<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Inventory\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Inventory\Enums\StockItemKind;
use App\Domain\Inventory\Enums\Unit;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    protected $model = StockItem::class;

    public function definition(): array
    {
        $name = fake()->randomElement([
            'Coca-Cola 33cl', 'Steak haché 150g', 'Pommes frites surgelées',
            'Rhum Diplomatico', 'Saumon frais kg', 'Pasta Linguine',
            'Beurre demi-sel', 'Lait UHT 1L', 'Espresso Beans',
            'Glace vanille pot', 'Caramel beurre salé', 'Farine T55',
        ]);
        return [
            'establishment_id' => Establishment::factory(),
            'sku' => strtoupper(fake()->bothify('SKU-####')),
            'name' => $name,
            'kind' => fake()->randomElement(StockItemKind::cases())->value,
            'unit' => fake()->randomElement(Unit::cases())->value,
            'cost_price' => fake()->randomFloat(2, 0.5, 50),
            'sale_price' => fake()->randomFloat(2, 1, 100),
            'tax_rate' => 0.20,
            'min_stock' => 5,
            'max_stock' => 100,
            'reorder_qty' => 20,
            'valuation_method' => 'AVG_COST',
            'is_active' => true,
        ];
    }

    public function beverage(): static
    {
        return $this->state(fn () => ['kind' => StockItemKind::BEVERAGE->value, 'unit' => Unit::BOTTLE->value]);
    }

    public function food(): static
    {
        return $this->state(fn () => ['kind' => StockItemKind::FOOD->value, 'unit' => Unit::KG->value]);
    }
}
