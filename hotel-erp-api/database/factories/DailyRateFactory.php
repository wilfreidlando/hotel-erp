<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyRate>
 */
class DailyRateFactory extends Factory
{
    protected $model = DailyRate::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'rate_plan_id' => RatePlan::factory(),
            'room_category_id' => RoomCategory::factory(),
            'rate_date' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'price' => fake()->randomFloat(2, 80, 500),
            'currency' => 'EUR',
            'metadata' => [],
        ];
    }
}
