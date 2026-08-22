<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Reservation\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Chantier 17 (M2), Vague 3 — copie sous l'espace de noms
 * `Domain\Reservation\Models` attendu par la résolution par
 * convention d'Eloquent (`ReservationLine::factory()` cherchait
 * `Database\Factories\Domain\Reservation\Models\ReservationLineFactory`,
 * inexistante — seule la copie racine `Database\Factories\ReservationLineFactory`
 * existait). Même patron déjà en place pour Reservation/RoomCategory/
 * Establishment/Group dans ce dépôt (une copie racine legacy + une
 * copie namespacée) — contenu identique à la copie racine, pas réinventé.
 *
 * @extends Factory<ReservationLine>
 */
class ReservationLineFactory extends Factory
{
    protected $model = ReservationLine::class;

    public function definition(): array
    {
        $checkIn = Carbon::parse(fake()->dateTimeBetween('+1 day', '+30 days'));
        $nights = fake()->numberBetween(1, 7);
        $checkOut = $checkIn->copy()->addDays($nights);

        return [
            'establishment_id' => Establishment::factory(),
            'reservation_id' => Reservation::factory(),
            'room_id' => null,
            'room_category_id' => null,
            'guest_full_name' => fake()->name(),
            'adults' => fake()->numberBetween(1, 2),
            'children' => 0,
            'infants' => 0,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'nights' => $nights,
            'nightly_rate' => fake()->randomFloat(2, 80, 500),
            'line_total' => 0, // caller can recompute
            'currency' => 'EUR',
            'status' => 'EXPECTED',
            'hk_dirty' => false,
            'notes' => null,
            'created_offline' => false,
            'terminal_id' => null,
            'synced_at' => now(),
            'lamport_seq' => 0,
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn () => [
            'status' => 'ASSIGNED',
            'hk_dirty' => false,
        ]);
    }

    public function inHouse(): static
    {
        return $this->state(fn () => [
            'status' => 'IN_HOUSE',
        ]);
    }
}
