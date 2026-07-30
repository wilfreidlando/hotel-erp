<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Pos\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Pos\Models\PosTable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PosTable>
 */
class PosTableFactory extends Factory
{
    protected $model = PosTable::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'section' => fake()->randomElement(['Terrasse', 'Salle', 'Bar']),
            'number' => (string) fake()->numberBetween(1, 50),
            'seats' => fake()->numberBetween(2, 8),
            'status' => 'free',
            'is_active' => true,
        ];
    }
}
