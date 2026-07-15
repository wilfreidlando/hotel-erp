<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Room\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomBedType;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'room_category_id' => null,
            'number' => (string) fake()->unique()->numberBetween(100, 999),
            'floor' => fake()->numberBetween(1, 10),
            'building' => fake()->randomElement(['A', 'B', 'C']),
            'wing' => fake()->randomElement(['North', 'South', null]),
            'area_sqm' => fake()->randomFloat(2, 18, 80),
            'max_occupancy' => fake()->numberBetween(1, 4),
            'bed_type' => fake()->randomElement(RoomBedType::cases())->value,
            'status' => RoomStatus::VACANT_CLEAN->value,
            'blocked_reason' => null,
            'blocked_until' => null,
            'notes' => fake()->optional()->sentence(),
            'created_offline' => false,
            'terminal_id' => null,
            'synced_at' => now(),
            'lamport_seq' => 0,
        ];
    }

    public function occupied(): static
    {
        return $this->state(fn () => [
            'status' => RoomStatus::OCCUPIED->value,
        ]);
    }

    public function dirty(): static
    {
        return $this->state(fn () => [
            'status' => RoomStatus::VACANT_DIRTY->value,
        ]);
    }

    public function clean(): static
    {
        return $this->state(fn () => [
            'status' => RoomStatus::VACANT_CLEAN->value,
        ]);
    }

    public function inspected(): static
    {
        return $this->state(fn () => [
            'status' => RoomStatus::VACANT_INSPECTED->value,
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn () => [
            'status' => RoomStatus::BLOCKED_MAINTENANCE->value,
            'blocked_reason' => 'Pipe repair',
        ]);
    }

    public function outOfOrder(): static
    {
        return $this->state(fn () => [
            'status' => RoomStatus::OUT_OF_ORDER->value,
            'blocked_reason' => 'Major renovation',
        ]);
    }

    public function onFloor(int $floor): static
    {
        return $this->state(fn () => [
            'floor' => $floor,
        ]);
    }

    public function inBuilding(string $building): static
    {
        return $this->state(fn () => [
            'building' => $building,
        ]);
    }
}
