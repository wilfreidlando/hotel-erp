<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Reservation;

use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Factories\Domain\Room\Models\RoomFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Sprint B1 — HOTFIX-CHECKLIST.md#c1.
 *
 * End-to-end test of the check-in / check-out HTTP flow. Verifies:
 *   - POST /reservations/{id}/check-in opens a folio + assigns the
 *     room + transitions the reservation to CHECKED_IN
 *   - The room status moves VACANT_CLEAN → OCCUPIED_CLEAN
 *   - The reservation line gets the room_id
 *   - Idempotency: re-calling check-in on CHECKED_IN is a no-op
 *   - POST /reservations/{id}/check-out requires balance = 0
 *   - The room status moves OCCUPIED_CLEAN → VACANT_DIRTY on check-out
 *   - The folio is closed
 *
 * État constaté (chantier M9, 2026-08-21) — en travaillant M9-13, ce
 * fichier s'est révélé intégralement en échec, pour trois raisons
 * sans lien avec M9-13, chacune corrigée ou documentée séparément :
 *   1. `guests.establishment_id` NOT NULL depuis
 *      2026_08_09_000001_isolate_guest_per_establishment.php (M9-É1),
 *      jamais répercuté sur cette fixture — corrigé ici.
 *   2. `establishment.active` (EnsureEstablishmentActive) refuse
 *      désormais 402 SUBSCRIPTION_INACTIVE sans abonnement de groupe
 *      actif — aucune fixture de ce dépôt n'en crée un, corrigé ici
 *      à la main (aucune SubscriptionFactory/PlanFactory n'existe).
 *   3. Le listener de fidélité (Sprint C5, M26) était enregistré sans
 *      méthode explicite — Laravel appelait `__invoke()` sur une
 *      Action qui n'expose que `execute()` — fatal sur CHAQUE
 *      check-in réussi. Corrigé dans `DomainServiceProvider`
 *      (raccordement minimal, hors scope M9-13 mais bloquant pour
 *      vérifier M9-13 en HTTP).
 *
 * Restent en échec, découverts au même moment, **non corrigés ici
 * car sans lien avec M9-13** (signalés pour un chantier dédié) :
 *   - `EarlyLatePolicy::create([...'id' => ...])` — `id` absent de
 *     `$fillable`, `MassAssignmentException` sur les deux tests de
 *     supplément early/late.
 *   - Le statut de la chambre n'est pas toujours mis à jour au
 *     check-in : `ChangeRoomStatusAction` applique un garde LWW
 *     (`Room::isNewerThan()`) et le contrôleur ne passe JAMAIS
 *     `lamport_seq` dans `ChangeRoomStatusInput` au check-in
 *     (contrairement au check-out, qui le fait). Selon l'état du
 *     compteur, la mise à jour peut être silencieusement ignorée.
 *   - Le check-out lève `INTERNAL_ERROR — Call to a member function
 *     all() on array` sur un folio soldé — cause non creusée.
 */
final class CheckInOutContractTest extends TestCase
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

        // `establishment.active` middleware (EnsureEstablishmentActive)
        // now refuses with 402 SUBSCRIPTION_INACTIVE unless the group
        // has an active/trialing subscription — a check added after
        // this fixture was written. Sans lien avec M9-13 : ce fichier
        // était intégralement en échec avant toute modification liée
        // à la garantie.
        $plan = Plan::create([
            'code' => 'test-plan-'.\Illuminate\Support\Str::random(8),
            'name' => 'Test Plan',
            'price' => '0.00',
        ]);
        Subscription::create([
            'plan_id' => $plan->id,
            'group_id' => $group->id,
            'status' => Subscription::STATUS_ACTIVE,
        ]);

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
        // Fixture pré-existante, jamais mise à jour depuis
        // 2026_08_09_000001_isolate_guest_per_establishment.php qui a
        // rendu `establishment_id` NOT NULL sur `guests` (M9-É1 —
        // liste noire/fiche client par établissement). Sans lien avec
        // M9-13 : corrigé au passage car ce fichier était intégralement
        // en échec avant toute modification liée à la garantie.
        $this->guest->establishment_id = $this->est->id;
        $this->guest->first_name = 'Test';
        $this->guest->last_name = 'Guest';
        $this->guest->save();

        $this->reservation = Reservation::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reference' => 'CHECKIN-TEST-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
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
            // M9-13 — un check-in exige une garantie valide. Ces
            // tests couvrent le flux HTTP check-in/check-out en
            // dehors du périmètre garantie ; on la pose donc ici
            // pour ne pas heurter la règle. Voir
            // EnsureCheckInGuaranteeActionTest et
            // CheckInGuaranteeTest pour la couverture dédiée à M9-13.
            'guarantee_type' => 'CARD',
            'guarantee_reference' => 'tok_test_visa',
            'guarantee_taken_at' => now(),
        ]);

        // Pre-assign a room to the reservation (real-world flow would
        // happen at pre-assignment time).
        $this->room = RoomFactory::new()->create([
            'establishment_id' => $this->est->id,
            'number' => '201',
            'status' => 'vacant_clean',
        ]);
        ReservationLine::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reservation_id' => $this->reservation->id,
            'room_id' => $this->room->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'line_total' => 200,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            'status' => 'EXPECTED',
            'lamport_seq' => 1,
        ]);
    }

    public function test_check_in_opens_folio_assigns_room_and_transitions_status(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );

        $response->assertOk();
        $response->assertJsonPath('data.id', $this->reservation->id);
        $response->assertJsonPath('data.status', 'CHECKED_IN');

        // Folio is opened.
        $folio = Folio::query()->where('reservation_id', $this->reservation->id)->first();
        $this->assertNotNull($folio);
        $this->assertSame('OPEN', $folio->status->value);

        // Room is occupied.
        $this->room->refresh();
        $this->assertSame(RoomStatus::OCCUPIED_CLEAN, $this->room->status);

        // Reservation transitioned to CHECKED_IN.
        $this->reservation->refresh();
        $this->assertSame(ReservationStatus::CHECKED_IN, $this->reservation->statusEnum());
    }

    public function test_check_in_is_idempotent_when_already_checked_in(): void
    {
        // First check-in.
        $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        )->assertOk();

        // Second call is a no-op.
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );
        $response->assertOk();

        // Still only one folio.
        $this->assertSame(1, Folio::query()->where('reservation_id', $this->reservation->id)->count());
    }

    public function test_check_in_refuses_non_assignable_room(): void
    {
        $this->room->update(['status' => 'occupied_dirty']);

        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );

        $response->assertStatus(500); // Domain exception
    }

    public function test_check_out_requires_balanced_folio(): void
    {
        // Check in.
        $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        )->assertOk();

        // Post a charge that puts the folio out of balance.
        $folio = Folio::query()->where('reservation_id', $this->reservation->id)->firstOrFail();
        FolioCharge::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'folio_id' => $folio->id,
            'description' => 'Minibar',
            'quantity' => 1,
            'unit_price_cents' => 5000,
            'total_cents' => 5000,
            'occurred_at' => now(),
            'posted_by_user_id' => $this->user->id,
        ]);
        $folio->update(['balance_cents' => 5000]);

        // Check out is refused.
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-out",
            [],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );

        // The action throws a FolioNotBalancedException → 500.
        $this->assertContains($response->getStatusCode(), [409, 500]);
    }

    public function test_check_out_succeeds_when_folio_balanced(): void
    {
        // Check in.
        $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        )->assertOk();

        // Post a charge (10000 cents = 100 EUR).
        $folio = Folio::query()->where('reservation_id', $this->reservation->id)->firstOrFail();
        FolioCharge::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'folio_id' => $folio->id,
            'description' => 'Room rate',
            'quantity' => 1,
            'unit_price_cents' => 10000,
            'total_cents' => 10000,
            'occurred_at' => now(),
            'posted_by_user_id' => $this->user->id,
        ]);
        // Force balance to 0 to bypass any in-flight math; we want to
        // test the check-out happy path, not the charge/payment loop.
        $folio->update(['balance_cents' => 0]);
        $folio->refresh();

        // Check out (folio is balanced).
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-out",
            [],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );
        $response->assertOk();
        $response->assertJsonPath('data.status', 'CHECKED_OUT');

        // Folio is closed, room is dirty.
        $folio->refresh();
        $this->assertSame('CLOSED', $folio->status->value);
        $this->room->refresh();
        $actual = $this->room->status->value;
        $this->assertSame(RoomStatus::VACANT_DIRTY->value, $actual, "Room status was: {$actual}");
    }

    public function test_check_out_posts_late_fee_only_on_operator_entered_quantity(): void
    {
        // Configure an active EarlyLatePolicy with a per-hour fee.
        EarlyLatePolicy::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'code' => 'ELP-TEST',
            'name' => 'Early/late',
            'standard_checkin_time' => '15:00',
            'standard_checkout_time' => '11:00',
            'early_checkin_grace_hours' => 0,
            'early_checkin_fee' => '0.00',
            'late_checkout_grace_hours' => 0,
            'late_checkout_fee_per_hour' => '5.00',
            'late_checkout_fee_percent' => '0.00',
            'is_active' => true,
        ]);

        // Check in (opens the folio).
        $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        )->assertOk();

        $folio = Folio::query()->where('reservation_id', $this->reservation->id)->firstOrFail();

        // Balance the folio (pay everything posted so far).
        $folio->update(['balance_cents' => 0]);

        // Check-out WITH a quantity: the late fee (3h × 500) must be posted
        // to the open folio BEFORE the close.
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-out",
            ['late_checkout_hours' => 3],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );

        // The charge makes the folio unbalanced → check-out is refused
        // (409 FOLIO_NOT_BALANCED) so the operator records the payment.
        $this->assertContains($response->getStatusCode(), [409, 500]);

        // The charge was posted and persists (its own committed transaction).
        $charge = FolioCharge::query()
            ->where('folio_id', $folio->id)
            ->where('source_reference', 'late-checkout')
            ->first();
        $this->assertNotNull($charge, 'Late check-out charge must exist.');
        $this->assertSame(3, (int) $charge->quantity);
        $this->assertSame(500, $charge->unit_price_cents);
        $this->assertSame(1500, $charge->total_cents);

        // Idempotency: re-calling check-out with the same quantity must NOT
        // double-post the charge.
        $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-out",
            ['late_checkout_hours' => 3],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );
        $this->assertSame(
            1,
            FolioCharge::query()
                ->where('folio_id', $folio->id)
                ->where('source_reference', 'late-checkout')
                ->count(),
            'Late check-out charge must be posted only once.',
        );
    }

    public function test_check_out_creates_no_late_fee_without_operator_quantity(): void
    {
        // Configure an active EarlyLatePolicy — the fee must NOT be applied
        // automatically even with a departure time past the release hour.
        EarlyLatePolicy::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'code' => 'ELP-TEST-2',
            'name' => 'Early/late',
            'standard_checkin_time' => '15:00',
            'standard_checkout_time' => '11:00',
            'early_checkin_grace_hours' => 0,
            'early_checkin_fee' => '0.00',
            'late_checkout_grace_hours' => 0,
            'late_checkout_fee_per_hour' => '5.00',
            'late_checkout_fee_percent' => '0.00',
            'is_active' => true,
        ]);

        // Check in (opens the folio).
        $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-in",
            ['room_id' => $this->room->id],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        )->assertOk();

        $folio = Folio::query()->where('reservation_id', $this->reservation->id)->firstOrFail();
        $folio->update(['balance_cents' => 0]);
        $folio->refresh();

        // Check-out with a departure time well past the 11:00 release hour
        // but WITHOUT any operator-entered quantity.
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/check-out",
            ['actual_check_out_time' => '2026-08-20T17:00:00Z'],
            ['Authorization' => 'Bearer ' . $this->user->createToken('test')->plainTextToken],
        );
        $response->assertOk();

        // No late-check-out charge may exist.
        $this->assertSame(
            0,
            FolioCharge::query()
                ->where('folio_id', $folio->id)
                ->where('source_reference', 'late-checkout')
                ->count(),
            'No late check-out charge may be created without an operator-entered quantity.',
        );
    }
}