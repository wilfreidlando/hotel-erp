<?php

declare(strict_types=1);

namespace Tests\Feature\Group;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for `GET /api/v1/groups/{id}/dashboard` (Sprint
 * "Chain Dashboard" — the chain-level KPIs endpoint).
 *
 * The action aggregates rooms + reservations across every
 * establishment in a group. The endpoint must:
 *   - return a clean per-establishment + per-group breakdown
 *   - compute occupancy from the actual room statuses
 *   - count today's arrivals / departures correctly
 *   - reject non-members with 403
 */
final class GroupDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;
    private Establishment $hotelA;
    private Establishment $hotelB;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->group = Group::factory()->create(['name' => 'Sunrise Hospitality']);
        $this->hotelA = Establishment::factory()->create([
            'group_id' => $this->group->id,
            'name' => 'Hôtel Sunrise Étoile',
        ]);
        $this->hotelB = Establishment::factory()->create([
            'group_id' => $this->group->id,
            'name' => 'Hôtel Sunrise Bay',
        ]);
        $this->owner = User::factory()->create([
            'email' => 'owner@sunrise.example',
            'is_platform_admin' => false,
        ]);
        // Bind owner to hotelA only (one hotel, but should still see
        // the whole group because they belong to the group via
        // hotelA).
        $this->hotelA->members()->create([
            'user_id' => $this->owner->id,
            'role' => 'owner',
            'active' => true,
            'joined_at' => now(),
        ]);
    }

    #[Test]
    public function group_member_can_fetch_their_group_dashboard(): void
    {
        $this->seedRoomsAndReservations();
        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/groups/{$this->group->id}/dashboard");
        $response->assertOk()->assertJsonStructure([
            'data' => [
                'group_id',
                'group_name',
                'as_of',
                'totals' => ['rooms_total', 'rooms_occupied', 'arrivals_today', 'departures_today'],
                'establishments' => [
                    '*' => [
                        'id', 'name', 'rooms' => ['total', 'occupied', 'occupancy_pct'],
                        'arrivals_today', 'departures_today',
                    ],
                ],
            ],
        ]);
    }

    #[Test]
    public function non_member_gets_403(): void
    {
        $outsider = User::factory()->create(['email' => 'outsider@example.com']);
        $response = $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/v1/groups/{$this->group->id}/dashboard");
        $response->assertForbidden();
    }

    #[Test]
    public function aggregates_rooms_and_occupancy_across_hotels(): void
    {
        // Hotel A: 3 rooms (1 occupied, 1 vacant_clean, 1 vacant_dirty)
        Room::factory()->create(['establishment_id' => $this->hotelA->id, 'status' => RoomStatus::OCCUPIED_CLEAN]);
        Room::factory()->create(['establishment_id' => $this->hotelA->id, 'status' => RoomStatus::VACANT_CLEAN]);
        Room::factory()->create(['establishment_id' => $this->hotelA->id, 'status' => RoomStatus::VACANT_DIRTY]);
        // Hotel B: 2 rooms (both occupied)
        Room::factory()->create(['establishment_id' => $this->hotelB->id, 'status' => RoomStatus::OCCUPIED_CLEAN]);
        Room::factory()->create(['establishment_id' => $this->hotelB->id, 'status' => RoomStatus::OCCUPIED_DIRTY]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/groups/{$this->group->id}/dashboard");

        $data = $response->json('data');
        $this->assertSame(5, $data['totals']['rooms_total']);
        $this->assertSame(3, $data['totals']['rooms_occupied']);
        $this->assertSame(60.0, $data['totals']['rooms_occupancy_pct']);
    }

    #[Test]
    public function counts_today_arrivals_and_departures(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Hotel A: 2 arrivals today, 1 departure today
        Reservation::factory()->create([
            'establishment_id' => $this->hotelA->id,
            'check_in_date' => $today,
            'check_out_date' => now()->addDays(2)->toDateString(),
            'status' => ReservationStatus::CHECKED_IN,
        ]);
        Reservation::factory()->create([
            'establishment_id' => $this->hotelA->id,
            'check_in_date' => $today,
            'check_out_date' => $today,
            'status' => ReservationStatus::CHECKED_IN,
        ]);
        Reservation::factory()->create([
            'establishment_id' => $this->hotelA->id,
            'check_in_date' => now()->subDays(3)->toDateString(),
            'check_out_date' => $today,
            'status' => ReservationStatus::CHECKED_OUT,
        ]);

        // Yesterday's check-in should NOT count as today's arrival
        Reservation::factory()->create([
            'establishment_id' => $this->hotelA->id,
            'check_in_date' => $yesterday,
            'check_out_date' => now()->addDays(2)->toDateString(),
            'status' => ReservationStatus::CONFIRMED,
        ]);

        // Cancelled reservation should NOT count
        Reservation::factory()->create([
            'establishment_id' => $this->hotelA->id,
            'check_in_date' => $today,
            'status' => ReservationStatus::CANCELLED,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/groups/{$this->group->id}/dashboard");

        $this->assertSame(2, $response->json('data.totals.arrivals_today'));
        $this->assertSame(1, $response->json('data.totals.departures_today'));
    }

    #[Test]
    public function excludes_archived_establishments(): void
    {
        $archived = Establishment::factory()->create([
            'group_id' => $this->group->id,
            'name' => 'Old Hotel',
            'status' => 'archived',
        ]);
        Room::factory()->create(['establishment_id' => $archived->id, 'status' => RoomStatus::OCCUPIED_CLEAN]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/groups/{$this->group->id}/dashboard");
        $ids = collect($response->json('data.establishments'))->pluck('id')->all();
        $this->assertNotContains($archived->id, $ids);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function seedRoomsAndReservations(): void
    {
        Room::factory()->create(['establishment_id' => $this->hotelA->id, 'status' => RoomStatus::VACANT_CLEAN]);
        Room::factory()->create(['establishment_id' => $this->hotelA->id, 'status' => RoomStatus::OCCUPIED_CLEAN]);
        Room::factory()->create(['establishment_id' => $this->hotelB->id, 'status' => RoomStatus::VACANT_DIRTY]);
    }
}
