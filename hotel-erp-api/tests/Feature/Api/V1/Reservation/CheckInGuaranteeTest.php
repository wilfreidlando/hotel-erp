<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Factories\Domain\Room\Models\RoomFactory;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Module 9 — M9-13 : « Aucune chambre n'est remise sans garantie
 * valide, sauf dérogation managériale tracée ».
 *
 * End-to-end HTTP coverage of `POST
 * /api/v1/establishment/reservations/{id}/check-in`:
 *   - a reservation that already carries a guarantee checks in
 *     normally;
 *   - one without a guarantee is refused (422 GUARANTEE_REQUIRED —
 *     `ErrorCode::GUARANTEE_REQUIRED->httpStatus()`, not 402:
 *     `INSUFFICIENT_GUARANTEE` is the distinct code mapped to 402);
 *   - a `head_receptionist` or `director` can waive the guarantee
 *     with a traced reason and the check-in proceeds;
 *   - a `receptionist` (not authorized to derogate, per
 *     `docs/01-metier/modules/M09-reservations.md §Rôles et
 *     permissions`) supplying the same reason is refused with 403,
 *     not silently ignored.
 */
final class CheckInGuaranteeTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;

    private User $receptionist;

    private User $headReceptionist;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $this->seed(RoleAndPermissionCatalogSeeder::class);

        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);

        // `EnsureEstablishmentActive` (middleware `establishment.active`,
        // present on every establishment-scoped route including
        // check-in) refuses with 402 SUBSCRIPTION_INACTIVE unless the
        // group carries an active/trialing subscription. Neither
        // `Group::factory()` nor `Establishment::factory()` creates
        // one — no `SubscriptionFactory`/`PlanFactory` exists in this
        // codebase at all, so the fixture is built by hand here.
        $plan = Plan::create([
            'code' => 'test-plan-'.Str::random(8),
            'name' => 'Test Plan',
            'price' => '0.00',
        ]);
        Subscription::create([
            'plan_id' => $plan->id,
            'group_id' => $group->id,
            'status' => Subscription::STATUS_ACTIVE,
        ]);

        $this->receptionist = $this->makeUserWithEstablishmentRole(
            EstablishmentRole::RECEPTIONIST,
            'receptionist@checkin-guarantee.test',
        );
        $this->headReceptionist = $this->makeUserWithEstablishmentRole(
            EstablishmentRole::HEAD_RECEPTIONIST,
            'head-receptionist@checkin-guarantee.test',
        );
    }

    private function makeUserWithEstablishmentRole(EstablishmentRole $role, string $email): User
    {
        $roleRow = Role::query()
            ->where('slug', $role->value)
            ->where('scope', 'establishment')
            ->firstOrFail();

        $user = User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password123456789'),
        ]);

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $roleRow->id,
            'establishment_id' => $this->establishment->id,
            'granted_at' => now(),
        ]);

        // M-EX-01 — ScopeToCurrentEstablishment lit le pivot legacy
        // user_establishment ; on le peuple aussi pour que la
        // résolution de tenant fonctionne des deux côtés (cf.
        // RoomApiRbacTest).
        DB::table('user_establishment')->insert([
            'user_id' => $user->id,
            'establishment_id' => $this->establishment->id,
            'role' => $role->value,
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function actingAsEstablishmentUser(User $user): self
    {
        Sanctum::actingAs($user, [], 'sanctum');

        return $this->withHeaders(['X-Establishment-Id' => $this->establishment->id]);
    }

    /**
     * @param  array<string, mixed>  $reservationOverrides
     */
    private function makeReservationWithLine(array $reservationOverrides = []): array
    {
        $guest = new Guest();
        $guest->id = (string) Str::uuid();
        // `guests.establishment_id` is NOT NULL since
        // 2026_08_09_000001_isolate_guest_per_establishment.php
        // (M9-É1 — guest isolation per establishment).
        $guest->establishment_id = $this->establishment->id;
        $guest->first_name = 'Test';
        $guest->last_name = 'Guest';
        $guest->save();

        $reservation = Reservation::create(array_merge([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reference' => 'GUAR-TEST-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_id' => $guest->id,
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
        ], $reservationOverrides));

        $room = RoomFactory::new()->create([
            'establishment_id' => $this->establishment->id,
            'number' => (string) random_int(100, 999),
            'status' => 'vacant_clean',
        ]);

        ReservationLine::create([
            'id' => (string) Str::uuid(),
            'establishment_id' => $this->establishment->id,
            'reservation_id' => $reservation->id,
            'room_id' => $room->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'line_total' => 200,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            'status' => 'EXPECTED',
            'lamport_seq' => 1,
        ]);

        return [$reservation, $room];
    }

    #[Test]
    public function check_in_succeeds_when_reservation_already_guaranteed(): void
    {
        [$reservation, $room] = $this->makeReservationWithLine([
            'guarantee_type' => 'CARD',
            'guarantee_reference' => 'tok_test_visa',
            'guarantee_taken_at' => now(),
        ]);

        $response = $this->actingAsEstablishmentUser($this->receptionist)->postJson(
            "/api/v1/establishment/reservations/{$reservation->id}/check-in",
            ['room_id' => $room->id],
        );

        $response->assertOk();
        $response->assertJsonPath('data.status', 'CHECKED_IN');
    }

    #[Test]
    public function check_in_is_refused_without_guarantee_and_without_waiver(): void
    {
        [$reservation, $room] = $this->makeReservationWithLine();

        $response = $this->actingAsEstablishmentUser($this->receptionist)->postJson(
            "/api/v1/establishment/reservations/{$reservation->id}/check-in",
            ['room_id' => $room->id],
        );

        // GuaranteeRequiredException → ErrorCode::GUARANTEE_REQUIRED
        // (422) — distinct from ErrorCode::INSUFFICIENT_GUARANTEE
        // (402), which this action does not raise.
        $response->assertStatus(422);
        $response->assertJsonPath('errors.0.code', 'GUARANTEE_REQUIRED');

        $reservation->refresh();
        $this->assertSame(ReservationStatus::CONFIRMED, $reservation->statusEnum());
    }

    #[Test]
    public function head_receptionist_can_waive_the_guarantee_and_the_waiver_is_traced(): void
    {
        [$reservation, $room] = $this->makeReservationWithLine();

        $response = $this->actingAsEstablishmentUser($this->headReceptionist)->postJson(
            "/api/v1/establishment/reservations/{$reservation->id}/check-in",
            [
                'room_id' => $room->id,
                'guarantee_waiver_reason' => 'Client habitué, direction informée, risque accepté.',
            ],
        );

        $response->assertOk();
        $response->assertJsonPath('data.status', 'CHECKED_IN');

        $reservation->refresh();
        $this->assertSame($this->headReceptionist->id, $reservation->guarantee_waived_by_user_id);
        $this->assertSame('Client habitué, direction informée, risque accepté.', $reservation->guarantee_waiver_reason);
        $this->assertNotNull($reservation->guarantee_waived_at);
    }

    #[Test]
    public function receptionist_without_derogation_role_is_refused_when_supplying_a_waiver_reason(): void
    {
        [$reservation, $room] = $this->makeReservationWithLine();

        $response = $this->actingAsEstablishmentUser($this->receptionist)->postJson(
            "/api/v1/establishment/reservations/{$reservation->id}/check-in",
            [
                'room_id' => $room->id,
                'guarantee_waiver_reason' => 'Je décide tout seul.',
            ],
        );

        // Refused outright (403), not silently ignored — the reason
        // must never be dropped and the check-in must never proceed
        // as if nothing had been requested.
        $response->assertForbidden();

        $reservation->refresh();
        $this->assertSame(ReservationStatus::CONFIRMED, $reservation->statusEnum());
        $this->assertNull($reservation->guarantee_waived_by_user_id);
    }
}
