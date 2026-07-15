<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Room\Models;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Room\Models\RoomStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomStatusHistory>
 */
class RoomStatusHistoryFactory extends Factory
{
    protected $model = RoomStatusHistory::class;

    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'establishment_id' => fn (array $attrs) => Room::find($attrs['room_id'])?->establishment_id
                ?? Room::factory(),
            'previous_status' => fake()->randomElement(RoomStatus::cases())->value,
            'new_status' => fake()->randomElement(RoomStatus::cases())->value,
            'changed_by_user_id' => null,
            'terminal_id' => null,
            'reason' => fake()->optional()->sentence(),
            'changed_at' => fake()->dateTimeBetween('-7 days', 'now'),
        ];
    }
}
