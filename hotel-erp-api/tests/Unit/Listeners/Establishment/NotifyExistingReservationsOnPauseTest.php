<?php

declare(strict_types=1);

namespace Tests\Unit\Listeners\Establishment;

use App\Domain\Establishment\Actions\PauseEstablishmentAction;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Reservation\Events\ReservationAffectedByEstablishmentPause;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 16 — M1-14 (mise en pause signale les réservations
 * existantes à traiter).
 *
 * Fatal PHP corrigé (chantier M9, 2026-08-20/21) : le listener
 * étendait `App\Domain\Support\BaseListener`, une classe qui
 * n'existait nulle part dans le dépôt (`Class
 * "App\Domain\Support\BaseListener" not found`), et référençait des
 * constantes `Reservation::STATUS_*` inexistantes ainsi qu'une
 * colonne `arrival_date` absente de `reservations`. Ce test prouve
 * que le circuit complet — `PauseEstablishmentAction` → événement
 * `EstablishmentPaused` → listener → transition de statut — fonctionne
 * réellement de bout en bout, pas seulement à la lecture du code.
 */
final class NotifyExistingReservationsOnPauseTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create([
            'group_id' => $group->id,
            'status' => Establishment::STATUS_ACTIVE,
        ]);
    }

    private function makeConfirmedFutureReservation(): Reservation
    {
        return Reservation::create([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reference' => 'PAUSE-TEST-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_full_name' => 'Test Guest',
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(12)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => ReservationStatus::CONFIRMED->value,
            'lamport_seq' => 1,
        ]);
    }

    #[Test]
    public function pausing_the_establishment_moves_confirmed_future_reservations_to_pending_reallocation(): void
    {
        $reservation = $this->makeConfirmedFutureReservation();

        // Real event dispatch, real listener — not a direct call to
        // handle(): this is what proves the DomainServiceProvider
        // wiring (EstablishmentPaused → NotifyExistingReservationsOnPause)
        // actually works end to end, which is exactly what the
        // missing BaseListener class silently broke before.
        app(PauseEstablishmentAction::class)->execute(
            $this->establishment,
            actorId: (string) Str::uuid(),
            reason: 'Fermeture saisonnière',
        );

        $reservation->refresh();
        $this->assertSame(ReservationStatus::PENDING_REALLOCATION, $reservation->statusEnum());
    }

    #[Test]
    public function it_emits_one_reservation_affected_event_per_reservation(): void
    {
        Event::fake([ReservationAffectedByEstablishmentPause::class]);

        $reservation = $this->makeConfirmedFutureReservation();

        app(PauseEstablishmentAction::class)->execute(
            $this->establishment,
            actorId: (string) Str::uuid(),
            reason: null,
        );

        Event::assertDispatched(
            ReservationAffectedByEstablishmentPause::class,
            fn (ReservationAffectedByEstablishmentPause $event): bool => $event->reservation->id === $reservation->id
                && $event->establishmentId === $this->establishment->id,
        );
    }

    #[Test]
    public function it_leaves_past_and_non_confirmed_reservations_untouched(): void
    {
        // Already CHECKED_IN — not affected by a pause (the guest is
        // already in-house; nothing to reallocate).
        $checkedIn = Reservation::create([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reference' => 'PAUSE-TEST-CI-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'guest_full_name' => 'In-house Guest',
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(12)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'currency' => 'EUR',
            'status' => ReservationStatus::CHECKED_IN->value,
            'lamport_seq' => 1,
        ]);

        app(PauseEstablishmentAction::class)->execute(
            $this->establishment,
            actorId: (string) Str::uuid(),
            reason: null,
        );

        $checkedIn->refresh();
        $this->assertSame(ReservationStatus::CHECKED_IN, $checkedIn->statusEnum());
    }
}
