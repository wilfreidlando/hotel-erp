<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Factories\Domain\Room\Models\RoomFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c4 — Reservation API contract tests.
 *
 * Drift 1 — `transferRoom`: backend accepts BOTH `to_room_id`
 *            (preferred) and `new_room_id` (legacy) — they are
 *            equivalent on the wire.
 * Drift 2 — `extendStay`: backend accepts `additional_nights`
 *            (preferred) and computes the delta from
 *            `new_check_out_date` (legacy).
 * Drift 3 — `takeGuarantee`: backend reads `guarantee_type` +
 *            `guarantee_reference`; legacy `provider_reference` is
 *            synthesised into a DEPOSIT kind.
 */
final class ReservationContractTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    private Room $roomA;

    private Room $roomB;

    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();
        \DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();

        // `EnsureEstablishmentActive` exige un abonnement actif sur
        // le groupe — même patron que `ReservationApiTest`.
        $plan = Plan::create([
            'code' => 'test-plan-' . substr((string) $this->est->id, 0, 8),
            'name' => 'Plan de test',
            'status' => Plan::STATUS_ACTIVE,
            'billing_period' => Plan::PERIOD_MONTHLY,
            'price' => 65_000,
            'currency' => 'XAF',
            'included_notifications_per_period' => 0,
            'included_storage_bytes' => 0,
            'included_users' => 10,
            'included_establishments' => 10,
            'overage_policy' => Plan::OVERAGE_BLOCK,
            'overage_unit_price' => 0,
            'features' => [],
            'trial_days' => 0,
        ]);
        Subscription::withoutGroupScope()->create([
            'plan_id' => $plan->id,
            'group_id' => $group->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);

        // Attach user to establishment so TenancyContext can resolve.
        \DB::table('user_establishment')->insert([
            'user_id' => $this->user->id,
            'establishment_id' => $this->est->id,
            'role' => 'manager',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ratePlan = RatePlan::factory()->create(['establishment_id' => $this->est->id]);
        $category = \App\Domain\RoomCategory\Models\RoomCategory::factory()->create(['establishment_id' => $this->est->id]);
        \DB::table('rate_plan_room_categories')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'rate_plan_id' => $ratePlan->id,
            'room_category_id' => $category->id,
            'establishment_id' => $this->est->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->roomA = RoomFactory::new()->create(['establishment_id' => $this->est->id, 'room_category_id' => $category->id]);
        $this->roomB = RoomFactory::new()->create(['establishment_id' => $this->est->id, 'room_category_id' => $category->id]);

        $this->reservation = Reservation::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reference' => 'PROBE-C4-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_full_name' => 'Test Guest',
            'guest_email' => 'guest@example.com',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'adults' => 2,
            'children' => 0,
            'infants' => 0,
            'room_category_id' => $this->roomA->room_category_id,
            'rate_plan_id' => $ratePlan->id,
            'currency' => 'EUR',
            'status' => ReservationStatus::CONFIRMED->value,
            'total_amount' => 200,
            'tax_amount' => 20,
            'lamport_seq' => 1,
        ]);

        // Attach the reservation line to roomA.
        \DB::table('reservation_lines')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reservation_id' => $this->reservation->id,
            'room_id' => $this->roomA->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 2,
            'line_total' => 200,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            'status' => 'ASSIGNED',
            'lamport_seq' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function token(): string
    {
        return $this->user->createToken('test')->plainTextToken;
    }

    // ─── Drift 1 — transferRoom ─────────────────────────────────────────

    public function test_transfer_room_accepts_to_room_id_preferred(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/transfer",
            ['to_room_id' => $this->roomB->id, 'reason' => 'Noise complaint'],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertOk();

        $line = \DB::table('reservation_lines')->where('reservation_id', $this->reservation->id)->first();
        $this->assertSame($this->roomB->id, $line->room_id);
    }

    public function test_transfer_room_accepts_new_room_id_legacy_alias(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/transfer",
            ['new_room_id' => $this->roomB->id, 'reason' => 'HVAC'],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertOk();

        $line = \DB::table('reservation_lines')->where('reservation_id', $this->reservation->id)->first();
        $this->assertSame($this->roomB->id, $line->room_id);
    }

    public function test_transfer_room_returns_422_when_neither_field_provided(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/transfer",
            ['reason' => 'No room id'],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertStatus(422);
        $response->assertJsonPath('errors.0.field', 'to_room_id');
    }

    // ─── Drift 2 — extendStay ────────────────────────────────────────────

    public function test_extend_stay_accepts_additional_nights(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/extend",
            ['additional_nights' => 3],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertOk();

        $this->reservation->refresh();
        $this->assertSame(2 + 3, $this->reservation->nights);
    }

    public function test_extend_stay_accepts_new_check_out_date_legacy_alias(): void
    {
        $newCheckout = now()->addDays(5)->toDateString(); // +3 nights from original

        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/extend",
            ['new_check_out_date' => $newCheckout],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertOk();

        $this->reservation->refresh();
        $this->assertSame(5, $this->reservation->nights);
    }

    // ─── Drift 3 — takeGuarantee ─────────────────────────────────────────

    public function test_take_guarantee_accepts_guarantee_type_canonical(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/guarantee",
            ['guarantee_type' => 'CARD', 'guarantee_reference' => 'tok_visa_123'],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertOk();

        $this->reservation->refresh();
        $this->assertSame('CARD', $this->reservation->guarantee_type);
        $this->assertSame('tok_visa_123', $this->reservation->guarantee_reference);
        $this->assertSame(ReservationStatus::GUARANTEED, $this->reservation->status);
    }

    public function test_take_guarantee_accepts_provider_reference_legacy_alias_as_deposit(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/guarantee",
            ['provider_reference' => 'dep_slip_42'],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertOk();

        $this->reservation->refresh();
        $this->assertSame('DEPOSIT', $this->reservation->guarantee_type);
        $this->assertSame('dep_slip_42', $this->reservation->guarantee_reference);
        $this->assertSame(ReservationStatus::GUARANTEED, $this->reservation->status);
    }

    public function test_take_guarantee_returns_422_when_no_type_provided(): void
    {
        $response = $this->postJson(
            "/api/v1/establishment/reservations/{$this->reservation->id}/guarantee",
            [],
            ['Authorization' => 'Bearer ' . $this->token()],
        );
        $response->assertStatus(422);
        $response->assertJsonPath('errors.0.field', 'guarantee_type');
    }
}