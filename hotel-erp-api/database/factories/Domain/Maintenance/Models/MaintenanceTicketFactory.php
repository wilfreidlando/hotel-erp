<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Maintenance\Models;

use App\Domain\Maintenance\Models\MaintenancePriority;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Room\Models\Room;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceTicket>
 */
final class MaintenanceTicketFactory extends Factory
{
    protected $model = MaintenanceTicket::class;

    public function definition(): array
    {
        return [
            'id' => UuidV7::generate(),
            'room_id' => Room::factory(),
            'establishment_id' => UuidV7::generate(),
            'status' => MaintenanceTicketStatus::OPEN->value,
            'priority' => MaintenancePriority::NORMAL->value,
            'category' => $this->faker->randomElement(['plumbing', 'electrical', 'hvac', 'furniture']),
            'title' => $this->faker->randomElement([
                'Fuite sous le lavabo',
                'Climatisation en panne',
                'Ampoule grillée',
                'Serrure bloquée',
            ]),
            'description' => $this->faker->sentence(10),
            'opened_by_user_id' => UuidV7::generate(),
            'opened_at' => now(),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => MaintenanceTicketStatus::IN_PROGRESS->value]);
    }

    public function resolved(): static
    {
        return $this->state(['status' => MaintenanceTicketStatus::RESOLVED->value]);
    }

    public function closed(): static
    {
        return $this->state([
            'status' => MaintenanceTicketStatus::CLOSED->value,
            'closed_at' => now(),
        ]);
    }

    public function urgent(): static
    {
        return $this->state(['priority' => MaintenancePriority::URGENT->value]);
    }
}
