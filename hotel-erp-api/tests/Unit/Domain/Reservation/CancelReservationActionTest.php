<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Actions\CancelReservationAction;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Module 9 — M9-19 : une annulation applique automatiquement la
 * politique d'annulation rattachée à l'établissement.
 *
 * Tests {@see CancelReservationAction} in isolation — no HTTP. Two
 * cases per la fiche module et le docblock de l'Action :
 *   - hors fenêtre d'annulation gratuite → pénalité posée sur le
 *     folio (base : `reservation.total_amount`, zone ouverte Q5) ;
 *   - dans la fenêtre d'annulation gratuite → aucune pénalité.
 */
final class CancelReservationActionTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;

    private string $actorId;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);

        // `folios.opened_by_user_id` carries a real FK to `users` —
        // unlike the EnsureCheckInGuaranteeAction fields, an opaque
        // UUID literal is not enough here.
        $this->actorId = User::factory()->create()->id;
    }

    /**
     * @param  array<string, mixed>  $reservationOverrides
     */
    private function makeReservationWithLine(array $reservationOverrides = []): Reservation
    {
        // `OpenFolioInput::$guest_id` is a required `string` — a
        // reservation without a guest attached would TypeError when
        // the penalty needs a folio opened on demand. Real fixtures
        // (e.g. CheckInGuaranteeTest) always attach a guest before
        // exercising folio-opening flows; this one does too.
        $guest = new Guest();
        $guest->id = (string) Str::uuid();
        $guest->establishment_id = $this->establishment->id;
        $guest->first_name = 'Test';
        $guest->last_name = 'Guest';
        $guest->save();

        $reservation = Reservation::create(array_merge([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reference' => 'CANCEL-TEST-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_id' => $guest->id,
            'guest_full_name' => 'Test Guest',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'total_amount' => '200.00',
            'currency' => 'EUR',
            'status' => ReservationStatus::CONFIRMED->value,
            'lamport_seq' => 1,
        ], $reservationOverrides));

        ReservationLine::create([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reservation_id' => $reservation->id,
            'check_in_date' => $reservation->check_in_date,
            'check_out_date' => $reservation->check_out_date,
            'nights' => 2,
            'line_total' => 200,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            'status' => 'EXPECTED',
            'lamport_seq' => 1,
        ]);

        return $reservation->fresh('lines');
    }

    private function makePercentPolicy(int $freeCancellationHours, string $penaltyPercent = '50.00'): CancellationPolicy
    {
        return CancellationPolicy::create([
            'establishment_id' => $this->establishment->id,
            'code' => 'FLEX-'.Str::random(6),
            'name' => 'Flexible',
            'free_cancellation_hours' => $freeCancellationHours,
            'penalty_type' => CancellationPolicy::PENALTY_PERCENT,
            'penalty_value' => $penaltyPercent,
            'is_refundable' => true,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function cancellation_outside_the_free_window_posts_a_penalty_on_the_folio(): void
    {
        $this->makePercentPolicy(freeCancellationHours: 48, penaltyPercent: '50.00');

        // check_in_date = today → hoursBeforeArrival = 0 < 48 → penalty.
        $reservation = $this->makeReservationWithLine([
            'check_in_date' => now()->toDateString(),
        ]);

        $result = app(CancelReservationAction::class)->execute(
            $reservation,
            $this->actorId,
            'Client indisponible',
        );

        $this->assertSame(ReservationStatus::CANCELLED, $result->statusEnum());

        $folio = Folio::query()->where('reservation_id', $reservation->id)->first();
        $this->assertNotNull($folio, 'A folio must have been opened to carry the penalty.');

        $charge = FolioCharge::query()->where('folio_id', $folio->id)->first();
        $this->assertNotNull($charge, 'The cancellation penalty must be posted on the folio.');
        // 50% of total_amount (200.00 EUR) = 100.00 EUR = 10000 cents.
        $this->assertSame(10000, $charge->total_cents);
    }

    #[Test]
    public function cancellation_within_the_free_window_posts_no_penalty(): void
    {
        $this->makePercentPolicy(freeCancellationHours: 48, penaltyPercent: '50.00');

        // check_in_date = 5 days from now → hoursBeforeArrival ≈ 120h ≥ 48 → free.
        $reservation = $this->makeReservationWithLine([
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(7)->toDateString(),
        ]);

        $result = app(CancelReservationAction::class)->execute(
            $reservation,
            $this->actorId,
            'Changement de plan',
        );

        $this->assertSame(ReservationStatus::CANCELLED, $result->statusEnum());

        // No folio should even need to be opened — no penalty to carry.
        $folio = Folio::query()->where('reservation_id', $reservation->id)->first();
        if ($folio !== null) {
            $this->assertSame(
                0,
                FolioCharge::query()->where('folio_id', $folio->id)->count(),
                'No cancellation penalty may be posted inside the free cancellation window.',
            );
        }
    }
}
