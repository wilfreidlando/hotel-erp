<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Rate\Models;

use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyRate>
 */
final class DailyRateFactory extends Factory
{
    protected $model = DailyRate::class;

    public function definition(): array
    {
        $ratePlan = RatePlan::factory();
        $roomCategory = RoomCategory::factory();

        return [
            'rate_plan_id' => $ratePlan,
            'room_category_id' => $roomCategory,
            // Mirrors the parent plan's establishment_id so the
            // row satisfies the RLS WITH CHECK at insert time.
            'establishment_id' => fn (array $attrs) => RatePlan::find($attrs['rate_plan_id'])?->establishment_id
                ?? $ratePlan,
            'rate_date' => fake()->dateTimeBetween('today', '+1 year'),
            'price' => fake()->randomFloat(2, 60, 700),
            'currency' => 'EUR',
            'metadata' => [],
        ];
    }
}
