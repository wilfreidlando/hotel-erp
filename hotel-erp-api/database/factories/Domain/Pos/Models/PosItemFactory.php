<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Pos\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Pos\Models\PosItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PosItem>
 */
class PosItemFactory extends Factory
{
    protected $model = PosItem::class;

    public function definition(): array
    {
        $name = fake()->randomElement([
            'Pavé de saumon', 'Steak frites', 'Pizza Margherita',
            'Burger Maison', 'Salade César', 'Coca-Cola 33cl',
            'Espresso', 'Café allongé', 'Rhum Coca',
            'Crème brûlée', 'Tarte tatin', 'Mocktail fruits rouges',
        ]);
        $kind = str_contains(strtolower($name), 'coca') || str_contains(strtolower($name), 'café')
            || str_contains(strtolower($name), 'espresso') || str_contains(strtolower($name), 'rhum')
            ? 'DRINK' : 'DISH';
        $station = $kind === 'DRINK' ? 'BAR' : 'KITCHEN';

        return [
            'establishment_id' => Establishment::factory(),
            'sku' => strtoupper(fake()->bothify('POS-####')),
            'name' => $name,
            'description' => fake()->sentence(),
            'kind' => $kind,
            'station' => $station,
            'price' => fake()->randomFloat(2, 5, 50),
            'tax_rate' => 0.10,
            'is_active' => true,
        ];
    }
}
