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
            // Chantier 16 — Vague 2 (M2-14) : par défaut un ticket
            // n'est PAS critique. Les tests qui exercent le
            // comportement de blocage utilisent `->critical()`.
            'is_critical' => false,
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

    /**
     * Chantier 16 — Vague 2 (M2-14) : marque le ticket comme
     * critique (sécurité, hygiène) — bloque la chambre à la vente
     * jusqu'à résolution. Par défaut, les tickets de la factory
     * ne sont **pas** critiques — c'est conforme à l'usage : la
     * plupart des pannes (ampoule grillée, etc.) ne bloquent pas
     * la chambre.
     */
    public function critical(): static
    {
        return $this->state(['is_critical' => true]);
    }
}
