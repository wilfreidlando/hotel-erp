<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Configuration\Models\ModificationPolicy;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Actions\ShortenStayAction;
use App\Domain\Reservation\Exceptions\ModificationNotAllowedException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 30 (25 août 2026), D-082 : la « suspension de séjour » du
 * catalogue M6 (M6-É1) n'est pas un concept distinct — un départ
 * anticipé décidé avant le check-out, symétrique de la prolongation
 * ({@see \App\Domain\Reservation\Actions\ExtendStayAction}). Gouvernée
 * par la même {@see ModificationPolicy}, pas par une politique dédiée.
 */
final class ShortenStayActionTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTOR_ID = '0197b1c2-2222-7000-8000-000000000002';

    private Establishment $establishment;
    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->establishment = Establishment::factory()->create();

        $checkIn = Carbon::tomorrow();
        $this->reservation = Reservation::factory()
            ->arrivingOn($checkIn, 5)
            ->create(['establishment_id' => $this->establishment->id]);

        ReservationLine::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reservation_id' => $this->reservation->id,
            'check_in_date' => $this->reservation->check_in_date,
            'check_out_date' => $this->reservation->check_out_date,
        ]);
    }

    private function makePolicy(array $overrides = []): ModificationPolicy
    {
        return ModificationPolicy::create(array_merge([
            'establishment_id' => $this->establishment->id,
            'code' => 'MODIF_TEST',
            'name' => 'Modification test',
            'allow_date_change' => true,
            'allow_room_change' => true,
            'fee_on_modification' => false,
            'modification_fee' => '0.00',
            'min_hours_before_checkin' => 0,
            'is_active' => true,
        ], $overrides));
    }

    #[Test]
    public function shortens_the_stay_by_the_requested_number_of_nights(): void
    {
        $this->makePolicy();

        $updated = app(ShortenStayAction::class)->execute($this->reservation, 2, self::ACTOR_ID);

        $this->assertSame(3, $updated->nights);
        $this->assertSame(
            $this->reservation->check_in_date->copy()->addDays(3)->toDateString(),
            $updated->check_out_date->toDateString(),
        );

        $line = $updated->lines()->first();
        $this->assertSame($updated->check_out_date->toDateString(), $line->check_out_date->toDateString());
    }

    #[Test]
    public function refuses_when_the_policy_disallows_date_change(): void
    {
        $this->makePolicy(['allow_date_change' => false]);

        $this->expectException(ModificationNotAllowedException::class);

        app(ShortenStayAction::class)->execute($this->reservation, 2, self::ACTOR_ID);
    }

    #[Test]
    public function refuses_to_shorten_a_stay_down_to_zero_or_negative_nights(): void
    {
        $this->makePolicy();

        $this->expectException(ModificationNotAllowedException::class);

        app(ShortenStayAction::class)->execute($this->reservation, 5, self::ACTOR_ID);
    }

    #[Test]
    public function without_an_active_policy_the_shortening_is_permissive(): void
    {
        // No ModificationPolicy row at all — same "absence = permissive,
        // behaviour unchanged" contract as ExtendStayAction/TransferRoomAction.
        $updated = app(ShortenStayAction::class)->execute($this->reservation, 1, self::ACTOR_ID);

        $this->assertSame(4, $updated->nights);
    }

    #[Test]
    public function posts_a_modification_fee_when_the_policy_requires_one(): void
    {
        // `guest_id` is never null through the real creation path
        // (`CreateReservationAction` always resolves or creates a
        // minimal Guest, M9-É22) — the factory default is an
        // artificial test-fixture gap, not a reachable production
        // state. `postModificationFee()` needs a real guest to open
        // a folio, same as `ExtendStayAction`/`TransferRoomAction`.
        $this->reservation->update(['guest_id' => \App\Domain\Guest\Models\Guest::factory()->create([
            'establishment_id' => $this->establishment->id,
        ])->id]);

        $this->makePolicy(['fee_on_modification' => true, 'modification_fee' => '5000.00']);

        // `folios.opened_by_user_id` is a real FK to `users` — the
        // fake ACTOR_ID literal used by the other cases (never
        // exercising the fee/folio-opening branch) doesn't satisfy it.
        $actor = \App\Domain\Identity\Models\User::factory()->create();

        $updated = app(ShortenStayAction::class)->execute($this->reservation->fresh(), 2, $actor->id);

        $folio = $updated->folios()->first();
        $this->assertNotNull($folio);
        $charge = $folio->charges()->first();
        $this->assertNotNull($charge);
        $this->assertSame(500000, $charge->unit_price_cents);
    }
}
