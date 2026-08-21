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
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Module 9 — M9-26/M9-27 : « Le statut liste noire du client est
 * vérifié automatiquement à la création de toute réservation [...]
 * Une alerte bloquante est présentée avant toute confirmation. La
 * réservation d'un client en liste noire exige une validation
 * managériale explicite, tracée ».
 *
 * End-to-end HTTP coverage of `POST
 * /api/v1/establishment/reservations`:
 *   - a reservation for a guest who is not blacklisted is created
 *     normally;
 *   - one for a blacklisted guest, without a waiver reason, is
 *     refused (422 BLACKLISTED_GUEST);
 *   - a `head_receptionist` or `director` can waive the blacklist
 *     with a traced reason and the reservation is created;
 *   - a `receptionist` (not authorized to derogate, per
 *     `docs/01-metier/modules/M09-reservations.md §Rôles et
 *     permissions`) supplying the same reason is refused with 403,
 *     not silently ignored.
 */
final class ReservationBlacklistTest extends TestCase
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
        // reservation creation) refuses with 402 SUBSCRIPTION_INACTIVE
        // unless the group carries an active/trialing subscription —
        // same fixture pattern as CheckInGuaranteeTest.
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
            'receptionist@reservation-blacklist.test',
        );
        $this->headReceptionist = $this->makeUserWithEstablishmentRole(
            EstablishmentRole::HEAD_RECEPTIONIST,
            'head-receptionist@reservation-blacklist.test',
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

    private function makeGuest(?string $blacklistStatus): Guest
    {
        $guest = new Guest();
        $guest->id = (string) Str::uuid();
        // `guests.establishment_id` is NOT NULL since
        // 2026_08_09_000001_isolate_guest_per_establishment.php
        // (M9-É1 — guest isolation per establishment).
        $guest->establishment_id = $this->establishment->id;
        $guest->first_name = 'Test';
        $guest->last_name = 'Guest';
        $guest->blacklist_status = $blacklistStatus;
        $guest->save();

        return $guest;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function reservationPayload(string $guestId, array $extra = []): array
    {
        return array_merge([
            'reference' => 'RES-BL-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'guest_id' => $guestId,
            'guest_full_name' => 'Test Guest',
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'adults' => 1,
        ], $extra);
    }

    #[Test]
    public function reservation_is_created_normally_for_a_guest_who_is_not_blacklisted(): void
    {
        $guest = $this->makeGuest(null);

        $response = $this->actingAsEstablishmentUser($this->receptionist)->postJson(
            '/api/v1/establishment/reservations',
            $this->reservationPayload($guest->id),
        );

        $response->assertCreated();
        $this->assertSame(1, Reservation::query()->where('guest_id', $guest->id)->count());
    }

    #[Test]
    public function reservation_is_refused_for_a_blacklisted_guest_without_waiver(): void
    {
        $guest = $this->makeGuest(Guest::BLACKLIST_ACTIVE);

        $response = $this->actingAsEstablishmentUser($this->receptionist)->postJson(
            '/api/v1/establishment/reservations',
            $this->reservationPayload($guest->id),
        );

        $response->assertStatus(422);
        $response->assertJsonPath('errors.0.code', 'BLACKLISTED_GUEST');

        $this->assertSame(0, Reservation::query()->where('guest_id', $guest->id)->count());
    }

    #[Test]
    public function head_receptionist_can_waive_the_blacklist_and_the_waiver_is_traced(): void
    {
        $guest = $this->makeGuest(Guest::BLACKLIST_ACTIVE);

        $response = $this->actingAsEstablishmentUser($this->headReceptionist)->postJson(
            '/api/v1/establishment/reservations',
            $this->reservationPayload($guest->id, [
                'blacklist_waiver_reason' => 'Client accompagné par la direction, dérogation accordée.',
            ]),
        );

        $response->assertCreated();

        $reservation = Reservation::query()->where('guest_id', $guest->id)->firstOrFail();
        $this->assertSame($this->headReceptionist->id, $reservation->blacklist_waived_by_user_id);
        $this->assertSame(
            'Client accompagné par la direction, dérogation accordée.',
            $reservation->blacklist_waiver_reason,
        );
        $this->assertNotNull($reservation->blacklist_waived_at);
    }

    #[Test]
    public function receptionist_without_derogation_role_is_refused_when_supplying_a_waiver_reason(): void
    {
        $guest = $this->makeGuest(Guest::BLACKLIST_ACTIVE);

        $response = $this->actingAsEstablishmentUser($this->receptionist)->postJson(
            '/api/v1/establishment/reservations',
            $this->reservationPayload($guest->id, [
                'blacklist_waiver_reason' => 'Je décide tout seul.',
            ]),
        );

        // Refused outright (403), not silently ignored — the reason
        // must never be dropped and the reservation must never be
        // created as if nothing had been requested.
        $response->assertForbidden();

        $this->assertSame(0, Reservation::query()->where('guest_id', $guest->id)->count());
    }
}
