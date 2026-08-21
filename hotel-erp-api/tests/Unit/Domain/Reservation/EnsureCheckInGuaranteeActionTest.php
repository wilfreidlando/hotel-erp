<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Reservation\Actions\EnsureCheckInGuaranteeAction;
use App\Domain\Reservation\Events\GuaranteeWaived;
use App\Domain\Reservation\Exceptions\GuaranteeRequiredException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Module 9 — M9-13 : « Aucune chambre n'est remise sans garantie
 * valide, sauf dérogation managériale tracée ».
 *
 * Tests {@see EnsureCheckInGuaranteeAction} in isolation — no HTTP,
 * no routing, no RBAC (the role gate lives in
 * `CheckInRequest::authorize()`, covered separately by
 * `tests/Feature/Api/V1/Reservation/CheckInGuaranteeTest.php`).
 */
final class EnsureCheckInGuaranteeActionTest extends TestCase
{
    use RefreshDatabase;

    // `guarantee_waived_by_user_id` is a `uuid` column — real actor
    // ids are always user UUIDs in production, so the fixtures use
    // valid UUIDs rather than opaque labels.
    private const string ACTOR_ID = '0197a1c2-1111-7000-8000-000000000001';

    private const string WAIVING_ACTOR_ID = '0197a1c2-2222-7000-8000-000000000002';

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeReservation(array $overrides = []): Reservation
    {
        return Reservation::create(array_merge([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reference' => 'RES-GUAR-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_full_name' => 'Test Guest',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'nights' => 1,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => ReservationStatus::CONFIRMED->value,
            'lamport_seq' => 1,
        ], $overrides));
    }

    #[Test]
    public function guaranteed_reservation_passes_through_unchanged(): void
    {
        Event::fake([GuaranteeWaived::class]);

        $reservation = $this->makeReservation([
            'guarantee_type' => 'CARD',
            'guarantee_reference' => 'tok_test_visa',
            'guarantee_taken_at' => now(),
        ]);

        $result = app(EnsureCheckInGuaranteeAction::class)->execute($reservation, self::ACTOR_ID, null);

        $this->assertSame($reservation->id, $result->id);
        $this->assertNull($result->guarantee_waived_by_user_id);
        $this->assertNull($result->guarantee_waiver_reason);
        Event::assertNotDispatched(GuaranteeWaived::class);
    }

    #[Test]
    public function ungaranteed_reservation_without_waiver_reason_is_refused(): void
    {
        $reservation = $this->makeReservation();

        $this->expectException(GuaranteeRequiredException::class);

        app(EnsureCheckInGuaranteeAction::class)->execute($reservation, self::ACTOR_ID, null);
    }

    #[Test]
    public function blank_waiver_reason_is_treated_as_no_waiver(): void
    {
        $reservation = $this->makeReservation();

        $this->expectException(GuaranteeRequiredException::class);

        app(EnsureCheckInGuaranteeAction::class)->execute($reservation, self::ACTOR_ID, '   ');
    }

    #[Test]
    public function ungaranteed_reservation_with_waiver_reason_records_a_traced_derogation(): void
    {
        Event::fake([GuaranteeWaived::class]);

        $reservation = $this->makeReservation();

        $result = app(EnsureCheckInGuaranteeAction::class)->execute(
            $reservation,
            self::WAIVING_ACTOR_ID,
            'Client fidèle connu de la direction, risque accepté.',
        );

        $this->assertSame(self::WAIVING_ACTOR_ID, $result->guarantee_waived_by_user_id);
        $this->assertSame('Client fidèle connu de la direction, risque accepté.', $result->guarantee_waiver_reason);
        $this->assertNotNull($result->guarantee_waived_at);

        // Persisted, not just held on the in-memory object.
        $reservation->refresh();
        $this->assertSame(self::WAIVING_ACTOR_ID, $reservation->guarantee_waived_by_user_id);

        Event::assertDispatched(
            GuaranteeWaived::class,
            fn (GuaranteeWaived $event): bool => $event->reservation->id === $reservation->id
                && $event->actorId === self::WAIVING_ACTOR_ID
                && $event->reason === 'Client fidèle connu de la direction, risque accepté.',
        );
    }
}
