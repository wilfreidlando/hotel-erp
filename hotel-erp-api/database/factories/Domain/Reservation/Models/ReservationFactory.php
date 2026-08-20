<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Reservation\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Chantier 5, Lot 7 — copie sous l'espace de noms `Domain\Reservation\Models`
 * attendu par la résolution par convention d'Eloquent
 * (`Reservation::factory()` cherchait `Database\Factories\Domain\Reservation\Models\ReservationFactory`,
 * inexistante — seule la copie racine `Database\Factories\ReservationFactory`
 * existait). Même patron déjà en place pour RoomCategory/Establishment/Group
 * dans ce dépôt (une copie racine legacy + une copie namespacée).
 *
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        $checkIn = Carbon::parse(fake()->dateTimeBetween('+1 day', '+30 days'));
        $nights = fake()->numberBetween(1, 7);
        $checkOut = $checkIn->copy()->addDays($nights);

        return [
            'establishment_id' => Establishment::factory(),
            'is_master' => true,
            'reference' => 'RES-'.strtoupper(fake()->bothify('??##??##')),
            'source' => fake()->randomElement(['DIRECT', 'OTA', 'BOOKING_ENGINE', 'AGENT']),
            'channel' => fake()->optional()->randomElement(['booking.com', 'expedia', 'direct-web']),
            'guest_id' => null,
            'guest_full_name' => fake()->name(),
            'guest_email' => fake()->optional()->safeEmail(),
            'guest_phone' => fake()->optional()->e164PhoneNumber(),
            'guest_locale' => 'fr-FR',
            'guest_country_code' => fake()->optional()->countryCode(),
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'nights' => $nights,
            'adults' => fake()->numberBetween(1, 4),
            'children' => 0,
            'infants' => 0,
            'room_category_id' => null,
            'rate_plan_id' => null,
            'currency' => 'EUR',
            'status' => ReservationStatus::DRAFT->value,
            'special_requests' => fake()->optional()->sentence(),
            'metadata' => [],
            'created_offline' => false,
            'terminal_id' => null,
            'synced_at' => now(),
            'lamport_seq' => 0,
            'idempotency_key' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => ReservationStatus::CONFIRMED->value,
            'confirmed_at' => now(),
        ]);
    }

    public function guaranteed(): static
    {
        return $this->state(fn () => [
            'status' => ReservationStatus::GUARANTEED->value,
            'guarantee_type' => 'CARD',
            'guarantee_reference' => 'tok_test_'.fake()->bothify('??##??##??##'),
            'guarantee_taken_at' => now(),
            'confirmed_at' => now(),
        ]);
    }

    public function checkedIn(): static
    {
        return $this->state(fn () => [
            'status' => ReservationStatus::CHECKED_IN->value,
            'confirmed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => ReservationStatus::CANCELLED->value,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Test cancellation',
        ]);
    }

    public function noShow(): static
    {
        return $this->state(fn () => [
            'status' => ReservationStatus::NO_SHOW->value,
            'cancelled_at' => now(),
            'cancellation_reason' => 'No-show',
        ]);
    }

    public function arrivingOn(Carbon $date, int $nights = 2): static
    {
        return $this->state(fn () => [
            'check_in_date' => $date->toDateString(),
            'check_out_date' => $date->copy()->addDays($nights)->toDateString(),
            'nights' => $nights,
        ]);
    }
}
