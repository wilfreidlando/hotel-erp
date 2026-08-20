<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Ids\UuidV7;
use App\Support\Lamport\LamportClock;
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the reservation API contract.
 *
 * Verifies the wired pipeline: FormRequest -> DTO -> Action -> Resource.
 * Covers the offline-first sync endpoint and the LWW behavior.
 */
final class ReservationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance('tenancy.disabled', true);

        // Chantier 5, Lot 7 — `LamportClock` est `final` : Mockery ne
        // peut plus produire un double injectable à sa place. Vraie
        // instance, adossée à un redis/db factices déterministes.
        $counter = 0;
        $redis = Mockery::mock(RedisConnection::class);
        $redis->shouldReceive('incr')->andReturnUsing(static function () use (&$counter): int {
            return ++$counter;
        });
        $redis->shouldReceive('get')->andReturnNull();
        $redis->shouldReceive('set')->andReturnNull();
        $redis->shouldReceive('incrby')->andReturnUsing(static function (string $key, int $by) use (&$counter): int {
            $counter += $by;
            return $counter;
        });
        $db = Mockery::mock(ConnectionInterface::class);
        $table = Mockery::mock(\Illuminate\Database\Query\Builder::class);
        $table->shouldReceive('where')->andReturnSelf();
        $table->shouldReceive('value')->andReturnNull();
        $db->shouldReceive('table')->andReturn($table);
        $this->app->instance(LamportClock::class, new LamportClock('test-lamport', $db, $redis));

        $this->establishment = Establishment::factory()->create();
        $this->user = User::factory()->create();
        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
            'joined_at' => now(),
        ]);

        // `EnsureEstablishmentActive` exige désormais un abonnement
        // actif sur le groupe de l'établissement — sans ça, tout
        // appel établissement renvoie 402 SUBSCRIPTION_INACTIVE, y
        // compris avec `tenancy.disabled`. Même patron que
        // `MaintenanceSyncTest`.
        $plan = Plan::create([
            'code' => 'test-plan-' . substr((string) $this->establishment->id, 0, 8),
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
            'group_id' => $this->establishment->group_id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/v1/establishment/reservations')->assertUnauthorized();
        $this->postJson('/api/v1/establishment/reservations', [])->assertUnauthorized();
        $this->postJson('/api/v1/establishment/reservations/quote', [])->assertUnauthorized();
    }

    #[Test]
    public function index_returns_paginated_reservations(): void
    {
        Reservation::factory()->count(3)->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/reservations')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'reference', 'status', 'check_in_date',
                        'check_out_date', 'nights', 'guest_full_name',
                    ],
                ],
            ]);
    }

    #[Test]
    public function store_creates_a_reservation_with_default_line(): void
    {
        $payload = [
            'reference' => 'RES-2026-00001',
            'guest_full_name' => 'Jean Dupont',
            'guest_email' => 'jean@example.com',
            'check_in_date' => '2026-08-01',
            'check_out_date' => '2026-08-04',
            'adults' => 2,
            'currency' => 'EUR',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/reservations', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.reference', 'RES-2026-00001')
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.nights', 3);

        $this->assertDatabaseHas('reservations', [
            'reference' => 'RES-2026-00001',
            'establishment_id' => $this->establishment->id,
        ]);

        $this->assertDatabaseCount('reservation_lines', 1);
    }

    #[Test]
    public function store_validates_required_fields(): void
    {
        // Ce contrat d'erreur est un tableau `errors[]` de
        // `{code, message, field}` (chantier 5, ADR-0050 §2.4), pas
        // la forme standard Laravel `errors: {field: [...]}}` que
        // `assertJsonValidationErrors` attend — d'où l'assertion
        // manuelle sur les champs plutôt que l'aide native.
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/reservations', [])
            ->assertUnprocessable();

        $fields = collect($response->json('errors'))->pluck('field')->all();
        foreach (['reference', 'guest_full_name', 'check_in_date', 'check_out_date'] as $expected) {
            $this->assertContains($expected, $fields);
        }
    }

    #[Test]
    public function store_dedupes_on_idempotency_key(): void
    {
        $idem = UuidV7::fresh();
        $payload = [
            'reference' => 'RES-2026-00002',
            'guest_full_name' => 'Jean',
            'check_in_date' => '2026-08-01',
            'check_out_date' => '2026-08-03',
            'idempotency_key' => $idem,
        ];

        $first = $this->actingAs($this->user)->postJson('/api/v1/establishment/reservations', $payload);
        $second = $this->actingAs($this->user)->postJson('/api/v1/establishment/reservations', $payload);

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Reservation::query()->where('idempotency_key', $idem)->count());
    }

    #[Test]
    public function confirm_endpoint_transitions_to_confirmed(): void
    {
        $reservation = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => ReservationStatus::DRAFT,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/reservations/{$reservation->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'CONFIRMED');

        $reservation->refresh();
        $this->assertSame('CONFIRMED', $reservation->status->value);
        $this->assertNotNull($reservation->confirmed_at);
    }

    #[Test]
    public function cancel_endpoint_transitions_to_cancelled(): void
    {
        $reservation = Reservation::factory()->confirmed()->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/reservations/{$reservation->id}/cancel", [
                'reason' => 'Guest requested',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED')
            ->assertJsonPath('data.cancellation_reason', 'Guest requested');
    }

    #[Test]
    public function no_show_endpoint_releases_the_room(): void
    {
        $reservation = Reservation::factory()->guaranteed()->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/reservations/{$reservation->id}/no-show", [
                'reason' => 'Guest did not arrive',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'NO_SHOW');

        $reservation->refresh();
        $this->assertSame('NO_SHOW', $reservation->status->value);
    }

    #[Test]
    public function extend_pushes_checkout_date(): void
    {
        $reservation = Reservation::factory()->confirmed()->create([
            'establishment_id' => $this->establishment->id,
            'check_in_date' => '2026-08-01',
            'check_out_date' => '2026-08-04',
            'nights' => 3,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/reservations/{$reservation->id}/extend", [
                'additional_nights' => 2,
            ])
            ->assertOk();

        $reservation->refresh();
        $this->assertSame(5, $reservation->nights);
        $this->assertSame('2026-08-06', $reservation->check_out_date->toDateString());
    }

    #[Test]
    public function guarantee_capture_promotes_to_guaranteed_from_confirmed(): void
    {
        $reservation = Reservation::factory()->confirmed()->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/reservations/{$reservation->id}/guarantee", [
                'guarantee_type' => 'CARD',
                'guarantee_reference' => 'tok_test_123',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'GUARANTEED')
            ->assertJsonPath('data.guarantee_type', 'CARD');
    }

    #[Test]
    public function quote_returns_full_breakdown(): void
    {
        $category = RoomCategory::factory()->create([
            'establishment_id' => $this->establishment->id,
            'base_rate' => 100,
        ]);
        $plan = RatePlan::factory()->bar()->create([
            'establishment_id' => $this->establishment->id,
            'base_rate' => 100,
            'currency' => 'EUR',
            'valid_from' => '2026-01-01',
            'min_stay' => 1,
            'max_stay' => 30,
        ]);
        DB::table('rate_plan_room_categories')->insert([
            'id' => UuidV7::fresh(),
            'rate_plan_id' => $plan->id,
            'room_category_id' => $category->id,
            'establishment_id' => $this->establishment->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/reservations/quote', [
                'rate_plan_id' => $plan->id,
                'room_category_id' => $category->id,
                'check_in_date' => '2026-08-01',
                'check_out_date' => '2026-08-04',
                'adults' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.nights', 3)
            ->assertJsonPath('data.subtotal', '300.00')
            ->assertJsonPath('data.currency', 'EUR');
    }

    #[Test]
    public function availability_returns_counts_per_category(): void
    {
        $category = RoomCategory::factory()->create([
            'establishment_id' => $this->establishment->id,
        ]);
        Room::factory()->count(5)->create([
            'establishment_id' => $this->establishment->id,
            'room_category_id' => $category->id,
        ]);

        $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/reservations/availability?check_in_date=2026-08-01&check_out_date=2026-08-04')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['room_category_id', 'total_rooms', 'sold', 'available'],
                ],
            ]);
    }

    #[Test]
    public function sync_creates_new_reservation_from_offline(): void
    {
        $payload = [
            'reservations' => [
                [
                    'reference' => 'RES-OFFLINE-001',
                    'guest_full_name' => 'Offline Guest',
                    'check_in_date' => '2026-08-01',
                    'check_out_date' => '2026-08-03',
                    'adults' => 1,
                    'created_offline' => true,
                    'lamport_seq' => 1,
                ],
            ],
            'terminal_id' => 'TABLET-01',
        ];

        $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/reservations', $payload)
            ->assertOk()
            ->assertJsonPath('data.synced', 1)
            ->assertJsonCount(0, 'data.rejected')
            ->assertJsonPath('data.entities.0.reference', 'RES-OFFLINE-001');

        $this->assertDatabaseHas('reservations', [
            'reference' => 'RES-OFFLINE-001',
            'created_offline' => true,
            'terminal_id' => 'TABLET-01',
        ]);
    }

    #[Test]
    public function sync_updates_existing_reservation_when_lamport_is_newer(): void
    {
        $existing = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reference' => 'RES-SYNC',
            'status' => ReservationStatus::DRAFT,
            'lamport_seq' => 3,
        ]);

        $payload = [
            'reservations' => [
                [
                    'id' => $existing->id,
                    'reference' => 'RES-SYNC',
                    'guest_full_name' => 'Updated Name',
                    'check_in_date' => '2026-08-01',
                    'check_out_date' => '2026-08-03',
                    'adults' => 2,
                    'status' => 'CONFIRMED',
                    'lamport_seq' => 5,
                ],
            ],
        ];

        $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/reservations', $payload)
            ->assertOk()
            ->assertJsonPath('data.synced', 1);

        $existing->refresh();
        $this->assertSame('Updated Name', $existing->guest_full_name);
        $this->assertSame('CONFIRMED', $existing->status->value);
        $this->assertGreaterThanOrEqual(5, $existing->lamport_seq);
    }

    #[Test]
    public function sync_reports_stale_writes_as_conflicts(): void
    {
        $existing = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reference' => 'RES-STALE',
            'status' => ReservationStatus::CONFIRMED,
            'lamport_seq' => 10,
        ]);

        $payload = [
            'reservations' => [
                [
                    'id' => $existing->id,
                    'reference' => 'RES-STALE',
                    'guest_full_name' => 'Stale Write',
                    'check_in_date' => '2026-08-01',
                    'check_out_date' => '2026-08-03',
                    'adults' => 1,
                    'status' => 'CANCELLED',   // never gets applied
                    'lamport_seq' => 3,        // older than server's 10
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/reservations', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 0)
            ->assertJsonCount(1, 'data.rejected')
            ->assertJsonPath('data.rejected.0.reason_code', 'LAMPORT_CONFLICT');

        $existing->refresh();
        $this->assertSame('CONFIRMED', $existing->status->value, 'Stale write must NOT mutate state.');
    }

    #[Test]
    public function guest_search_returns_recent_reservations(): void
    {
        Reservation::factory()->count(2)->create([
            'establishment_id' => $this->establishment->id,
            'guest_email' => 'matching@example.com',
        ]);
        Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'guest_email' => 'other@example.com',
        ]);

        $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/guests/search?q=matching')
            ->assertOk()
            ->assertJsonPath('meta.count', 2);
    }

    #[Test]
    public function show_by_reference_finds_reservation(): void
    {
        $reservation = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reference' => 'RES-FINDABLE',
        ]);

        $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/reservations/by-reference/RES-FINDABLE')
            ->assertOk()
            ->assertJsonPath('data.id', $reservation->id);
    }

    #[Test]
    public function audit_endpoint_returns_recent_entries(): void
    {
        $reservation = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $this->actingAs($this->user)
            ->getJson("/api/v1/establishment/reservations/{$reservation->id}/audit")
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => ['count'],
            ]);
    }
}
