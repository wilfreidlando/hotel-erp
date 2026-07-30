<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Inventory\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Inventory\Enums\WarehouseKind;
use App\Domain\Inventory\Models\StockWarehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockWarehouse>
 */
class StockWarehouseFactory extends Factory
{
    protected $model = StockWarehouse::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'WH-' . strtoupper(fake()->lexify('????')),
            'name' => fake()->company() . ' Storage',
            'kind' => fake()->randomElement(WarehouseKind::cases())->value,
            'address' => fake()->streetAddress(),
            'is_active' => true,
        ];
    }

    public function kitchen(): static
    {
        return $this->state(fn () => ['kind' => WarehouseKind::KITCHEN->value, 'code' => 'KITCHEN-MAIN']);
    }

    public function bar(): static
    {
        return $this->state(fn () => ['kind' => WarehouseKind::BAR->value, 'code' => 'BAR-MAIN']);
    }

    public function technique(): static
    {
        return $this->state(fn () => ['kind' => WarehouseKind::TECHNIQUE->value, 'code' => 'TECH-MAIN']);
    }
}
