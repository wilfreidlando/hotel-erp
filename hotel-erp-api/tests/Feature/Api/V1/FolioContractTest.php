<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Actions\CloseFolioAction;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Actions\PostPaymentAction;
use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Exceptions\FolioAlreadyClosedException;
use App\Domain\Folio\Exceptions\FolioNotBalancedException;
use App\Domain\Folio\Models\Folio;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Enums\GuaranteeType;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use Database\Factories\Domain\Room\Models\RoomFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Sprint B1 — HOTFIX-CHECKLIST.md#c1.
 *
 * End-to-end test of the check-in / check-out flow with the new
 * Folio aggregate. Verifies:
 *   - OpenFolioAction is idempotent on (establishment_id, reservation_id)
 *   - PostChargeAction updates the running balance
 *   - PostPaymentAction reduces the running balance
 *   - CloseFolioAction refuses non-zero balance
 *   - The chain Open → Charge → Pay → Close works for a balanced folio
 */
final class FolioContractTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    private Reservation $reservation;

    private Guest $guest;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();
        DB::table('user_establishment')->insert([
            'user_id' => $this->user->id,
            'establishment_id' => $this->est->id,
            'role' => 'manager',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->guest = new Guest();
        $this->guest->id = (string) \Illuminate\Support\Str::uuid();
        // `establishment_id` manquait — la contrainte NOT NULL n'a
        // jamais été franchie tant que ce test n'avait pas tourné
        // contre une vraie base (trouvé le 19 août 2026, chantier 5).
        $this->guest->establishment_id = $this->est->id;
        $this->guest->first_name = 'Test';
        $this->guest->last_name = 'Guest';
        $this->guest->save();

        $this->reservation = Reservation::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reference' => 'FOLIO-TEST-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_id' => $this->guest->id,
            'guest_full_name' => 'Test Guest',
            'guest_email' => 'guest@example.com',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => ReservationStatus::CONFIRMED->value,
            'lamport_seq' => 1,
        ]);

        $this->room = RoomFactory::new()->create([
            'establishment_id' => $this->est->id,
            'number' => '101',
            'status' => 'vacant_clean',
        ]);
    }

    private function openFolio(): Folio
    {
        return app(OpenFolioAction::class)->execute(new OpenFolioInput(
            establishment_id: $this->est->id,
            reservation_id: $this->reservation->id,
            guest_id: $this->guest->id,
            currency: 'EUR',
            opened_by_user_id: $this->user->id,
        ));
    }

    public function test_open_folio_is_idempotent_on_reservation(): void
    {
        $first = $this->openFolio();
        $second = $this->openFolio();
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Folio::query()->where('reservation_id', $this->reservation->id)->count());
    }

    public function test_open_folio_starts_with_zero_balance(): void
    {
        $folio = $this->openFolio();
        $this->assertSame(0, $folio->balance_cents);
        $this->assertSame('OPEN', $folio->status->value);
        $this->assertSame('EUR', $folio->currency);
    }

    public function test_post_charge_increments_balance(): void
    {
        $folio = $this->openFolio();

        app(PostChargeAction::class)->execute(PostChargeInput::fromArray([
            'folio_id' => $folio->id,
            'description' => 'Room rate — 2 nights',
            'unit_price_cents' => 20000, // 200.00 EUR per night
            'quantity' => 2,
            'posted_by_user_id' => $this->user->id,
        ]));

        $folio->refresh();
        $this->assertSame(40000, $folio->balance_cents);
    }

    public function test_post_payment_reduces_balance(): void
    {
        $folio = $this->openFolio();
        app(PostChargeAction::class)->execute(PostChargeInput::fromArray([
            'folio_id' => $folio->id,
            'description' => 'Room rate',
            'unit_price_cents' => 10000,
            'quantity' => 1,
            'posted_by_user_id' => $this->user->id,
        ]));

        // We don't have a real Payment here — but the junction requires
        // a payment_id. Create one synthetically to test PostPaymentAction.
        $payment = DB::table('payments')->insertGetId([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'method' => 'CASH',
            'status' => 'captured',
            'kind' => 'SETTLEMENT',
            'amount' => '100.00',
            'currency' => 'EUR',
            'received_at' => now(),
            'received_by_user_id' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $paymentId = DB::table('payments')->where('id', $payment)->value('id');

        app(PostPaymentAction::class)->execute(new PostPaymentInput(
            folio_id: $folio->id,
            payment_id: $paymentId,
            amount_cents: 10000,
            currency: 'EUR',
            posted_by_user_id: $this->user->id,
        ));

        $folio->refresh();
        $this->assertSame(0, $folio->balance_cents);
    }

    public function test_close_folio_refuses_non_zero_balance(): void
    {
        $folio = $this->openFolio();
        app(PostChargeAction::class)->execute(PostChargeInput::fromArray([
            'folio_id' => $folio->id,
            'description' => 'Room rate',
            'unit_price_cents' => 10000,
            'quantity' => 1,
            'posted_by_user_id' => $this->user->id,
        ]));

        $this->expectException(FolioNotBalancedException::class);
        app(CloseFolioAction::class)->execute($folio->id, $this->user->id);
    }

    public function test_close_folio_succeeds_when_balanced(): void
    {
        $folio = $this->openFolio();
        app(PostChargeAction::class)->execute(PostChargeInput::fromArray([
            'folio_id' => $folio->id,
            'description' => 'Room rate',
            'unit_price_cents' => 10000,
            'quantity' => 1,
            'posted_by_user_id' => $this->user->id,
        ]));

        // Settle with a payment.
        $paymentId = DB::table('payments')->insertGetId([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'method' => 'CASH',
            'status' => 'captured',
            'kind' => 'SETTLEMENT',
            'amount' => '100.00',
            'currency' => 'EUR',
            'received_at' => now(),
            'received_by_user_id' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $paymentId = DB::table('payments')->where('id', $paymentId)->value('id');
        app(PostPaymentAction::class)->execute(new PostPaymentInput(
            folio_id: $folio->id,
            payment_id: $paymentId,
            amount_cents: 10000,
            currency: 'EUR',
            posted_by_user_id: $this->user->id,
        ));

        // Now balance is 0 → close succeeds.
        $closed = app(CloseFolioAction::class)->execute($folio->id, $this->user->id);
        $this->assertSame(FolioStatus::CLOSED, $closed->status);
        $this->assertNotNull($closed->closed_at);
        $this->assertSame($this->user->id, $closed->closed_by_user_id);
    }

    public function test_close_folio_throws_already_closed(): void
    {
        $folio = $this->openFolio();
        $folio->update(['status' => FolioStatus::CLOSED->value, 'closed_at' => now()]);

        $this->expectException(FolioAlreadyClosedException::class);
        app(CloseFolioAction::class)->execute($folio->id, $this->user->id);
    }

    public function test_folio_relation_accessible_from_reservation(): void
    {
        $folio = $this->openFolio();
        $folios = $this->reservation->folios()->get();
        $this->assertCount(1, $folios);
        $this->assertSame($folio->id, $folios->first()->id);
    }
}