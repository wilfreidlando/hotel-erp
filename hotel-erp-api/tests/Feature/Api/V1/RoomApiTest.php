<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RoomApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        // Les routes `establishment/rooms/*` sont gatées par
        // `require.permission:establishment.*` depuis le chantier 17
        // (17 août 2026) — sans catalogue seedé et sans membre
        // habilité, chaque requête HTTP échouait avant même d'atteindre
        // le contrôleur (jamais exécuté contre une vraie base avant
        // cette session, chantier 5, 19 août 2026).
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $this->establishment = Establishment::factory()->withMember()->create();
        $this->user = $this->establishment->members()->first()->user;

        // `EnsureEstablishmentActive` (SA-É1/SA-10, pré-existant) bloque
        // toute route établissement sans abonnement actif du groupe.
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

    // ─── CRUD ─────────────────────────────────────────────────────────────────

    #[Test]
    public function index_returns_paginated_rooms(): void
    {
        Room::factory()->count(3)->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/rooms');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'number', 'floor', 'building', 'wing',
                        'status', 'bed_type', 'max_occupancy', 'is_available',
                    ],
                ],
            ]);
    }

    #[Test]
    public function index_filters_by_status(): void
    {
        Room::factory()->occupied()->create(['establishment_id' => $this->establishment->id]);
        Room::factory()->clean()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/rooms?status=OCCUPIED');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('OCCUPIED', $data[0]['status']);
    }

    #[Test]
    public function show_returns_room_with_relations(): void
    {
        $room = Room::factory()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/establishment/rooms/{$room->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $room->id)
            ->assertJsonPath('data.status_label', 'Vacant – Clean');
    }

    #[Test]
    public function store_creates_room(): void
    {
        $payload = [
            'number' => '301',
            'floor' => 3,
            'building' => 'A',
            'wing' => 'North',
            'max_occupancy' => 2,
            'bed_type' => 'DOUBLE',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/rooms', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.number', '301')
            ->assertJsonPath('data.status', 'VACANT_CLEAN');

        $this->assertDatabaseHas('rooms', [
            'number' => '301',
            'establishment_id' => $this->establishment->id,
        ]);
    }

    #[Test]
    public function update_modifies_room(): void
    {
        $room = Room::factory()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->patchJson("/api/v1/establishment/rooms/{$room->id}", [
                'number' => '999',
                'floor' => 10,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.number', '999')
            ->assertJsonPath('data.floor', 10);
    }

    #[Test]
    public function destroy_soft_deletes_room(): void
    {
        $room = Room::factory()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/establishment/rooms/{$room->id}");

        $response->assertNoContent();
        $this->assertSoftDeleted('rooms', ['id' => $room->id]);
    }

    // ─── Status ───────────────────────────────────────────────────────────────

    #[Test]
    public function change_status_updates_room_and_creates_history(): void
    {
        $room = Room::factory()->clean()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/rooms/{$room->id}/status", [
                'status' => 'OCCUPIED',
                'reason' => 'Guest arrival',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'OCCUPIED');

        $this->assertDatabaseHas('room_status_history', [
            'room_id' => $room->id,
            'previous_status' => 'VACANT_CLEAN',
            'new_status' => 'OCCUPIED',
            'reason' => 'Guest arrival',
        ]);
    }

    #[Test]
    public function change_status_fails_for_invalid_status(): void
    {
        $room = Room::factory()->clean()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/rooms/{$room->id}/status", [
                'status' => 'INVALID_STATUS',
            ]);

        $response->assertUnprocessable();
    }

    #[Test]
    public function block_room_sets_blocked_status_and_reason(): void
    {
        $room = Room::factory()->clean()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/rooms/{$room->id}/block", [
                'blocked_status' => 'BLOCKED_MAINTENANCE',
                'reason' => 'Plumbing work',
                'blocked_until' => now()->addDays(3)->toIso8601String(),
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'BLOCKED_MAINTENANCE')
            ->assertJsonPath('data.blocked_reason', 'Plumbing work');
    }

    #[Test]
    public function unblock_restores_clean_status(): void
    {
        $room = Room::factory()->maintenance()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/rooms/{$room->id}/unblock");

        $response->assertOk()
            ->assertJsonPath('data.status', 'VACANT_CLEAN')
            ->assertJsonPath('data.blocked_reason', null);
    }

    #[Test]
    public function unblock_with_target_status(): void
    {
        $room = Room::factory()->maintenance()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/establishment/rooms/{$room->id}/unblock?target_status=VACANT_DIRTY");

        $response->assertOk()
            ->assertJsonPath('data.status', 'VACANT_DIRTY');
    }

    // ─── Rack ─────────────────────────────────────────────────────────────────

    #[Test]
    public function rack_returns_all_rooms_with_summary(): void
    {
        Room::factory()->occupied()->create(['establishment_id' => $this->establishment->id]);
        Room::factory()->clean()->create(['establishment_id' => $this->establishment->id]);
        Room::factory()->dirty()->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/rooms-rack');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'number', 'status', 'status_color',
                        'is_available', 'is_occupied', 'is_blocked',
                    ],
                ],
                'meta' => ['summary'],
            ]);

        $meta = $response->json('meta.summary');
        $this->assertArrayHasKey('OCCUPIED', $meta);
        $this->assertArrayHasKey('VACANT_CLEAN', $meta);
    }

    #[Test]
    public function rack_filters_by_building(): void
    {
        Room::factory()->inBuilding('A')->create(['establishment_id' => $this->establishment->id]);
        Room::factory()->inBuilding('B')->create(['establishment_id' => $this->establishment->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/establishment/rooms-rack?building=A');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
    }

    // ─── History ──────────────────────────────────────────────────────────────

    #[Test]
    public function history_returns_status_changes(): void
    {
        $room = Room::factory()->create(['establishment_id' => $this->establishment->id]);

        RoomStatusHistory::factory()->count(3)->create([
            'room_id' => $room->id,
            'establishment_id' => $this->establishment->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/establishment/rooms/{$room->id}/history");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'room_id', 'previous_status',
                        'new_status', 'changed_at',
                    ],
                ],
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    // ─── Offline / Sync ───────────────────────────────────────────────────────

    #[Test]
    public function sync_creates_new_room_from_offline(): void
    {
        $payload = [
            'rooms' => [
                [
                    'number' => '501',
                    'floor' => 5,
                    'building' => 'C',
                    'max_occupancy' => 2,
                    'bed_type' => 'KING',
                    'created_offline' => true,
                ],
            ],
            'terminal_id' => 'TABLET-01',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/rooms', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 1)
            ->assertJsonPath('data.entities.data.0.number', '501');

        $this->assertDatabaseHas('rooms', [
            'number' => '501',
            'created_offline' => true,
            'terminal_id' => 'TABLET-01',
        ]);
    }

    #[Test]
    public function sync_updates_existing_room(): void
    {
        $room = Room::factory()->clean()->create([
            'establishment_id' => $this->establishment->id,
            'number' => '202',
            'floor' => 2,
            'lamport_seq' => 3,
        ]);

        $payload = [
            'rooms' => [
                [
                    'id' => $room->id,
                    'number' => '202',
                    'status' => 'VACANT_DIRTY',
                    'lamport_seq' => 5, // newer than server's 3
                ],
            ],
            'terminal_id' => 'TABLET-02',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/rooms', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 1);

        $room->refresh();
        $this->assertEquals('VACANT_DIRTY', $room->status->value);
        $this->assertEquals(5, $room->lamport_seq);
    }

    #[Test]
    public function sync_skips_stale_update_lww(): void
    {
        $room = Room::factory()->clean()->create([
            'establishment_id' => $this->establishment->id,
            'number' => '303',
            'status' => 'VACANT_CLEAN',
            'lamport_seq' => 10,
        ]);

        // Simulate an old offline write arriving after a newer local change
        $payload = [
            'rooms' => [
                [
                    'id' => $room->id,
                    'number' => '303',
                    'status' => 'OCCUPIED',    // stale intent
                    'lamport_seq' => 5,        // old seq
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/rooms', $payload);

        // Chantier 5, Lot 2 (ADR-0050 §2.3) : le rejet est signalé,
        // jamais silencieux — visible dans `rejected[]`, absent de
        // `entities[]`.
        $response->assertOk()
            ->assertJsonPath('data.entities', [])
            ->assertJsonPath('data.rejected.0.reason_code', 'LWW_STALE');

        // Room status must NOT change — LWW rejected
        $room->refresh();
        $this->assertEquals('VACANT_CLEAN', $room->status->value);
    }

    #[Test]
    public function sync_rejects_batch_without_rooms(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/sync/rooms', []);

        $response->assertUnprocessable();
    }

    #[Test]
    public function unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/v1/establishment/rooms')->assertUnauthorized();
        $this->postJson('/api/v1/establishment/rooms', [])->assertUnauthorized();
        $this->getJson('/api/v1/establishment/rooms-rack')->assertUnauthorized();
        $this->postJson('/api/v1/establishment/sync/rooms', [])->assertUnauthorized();
    }

    #[Test]
    public function store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/rooms', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['number']);
    }
}
