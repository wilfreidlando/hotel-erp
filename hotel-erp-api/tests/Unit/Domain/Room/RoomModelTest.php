<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Room;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RoomModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function room_uses_uuid_v7_trait(): void
    {
        $traits = class_uses(Room::class);
        $this->assertContains(HasUuids::class, $traits);
    }

    #[Test]
    public function room_is_tenant_scoped(): void
    {
        $room = Room::factory()->create();
        $this->assertNotNull($room->establishment_id);
    }

    #[Test]
    public function is_available_returns_true_for_clean_and_inspected(): void
    {
        $clean = Room::factory()->clean()->make();
        $inspected = Room::factory()->inspected()->make();

        $this->assertTrue($clean->isAvailable());
        $this->assertTrue($inspected->isAvailable());
    }

    #[Test]
    public function is_available_returns_false_for_occupied_and_dirty(): void
    {
        $occupied = Room::factory()->occupied()->make();
        $dirty = Room::factory()->dirty()->make();

        $this->assertFalse($occupied->isAvailable());
        $this->assertFalse($dirty->isAvailable());
    }

    #[Test]
    public function is_occupied_returns_true_only_for_occupied(): void
    {
        $occupied = Room::factory()->occupied()->make();
        $clean = Room::factory()->clean()->make();

        $this->assertTrue($occupied->isOccupied());
        $this->assertFalse($clean->isOccupied());
    }

    #[Test]
    public function is_blocked_returns_true_for_blocked_statuses(): void
    {
        $maint = Room::factory()->maintenance()->make();
        $ooo = Room::factory()->outOfOrder()->make();
        $clean = Room::factory()->clean()->make();

        $this->assertTrue($maint->isBlocked());
        $this->assertTrue($ooo->isBlocked());
        $this->assertFalse($clean->isBlocked());
    }

    #[Test]
    public function is_newer_than_compares_lamport_seq(): void
    {
        $room = Room::factory()->make(['lamport_seq' => 5]);

        // Higher seq → newer
        $this->assertTrue($room->isNewerThan(['lamport_seq' => 10, 'updated_at' => '2000-01-01 00:00:00']));

        // Lower seq → older
        $this->assertFalse($room->isNewerThan(['lamport_seq' => 2, 'updated_at' => now()]));
    }

    #[Test]
    public function is_newer_than_uses_timestamp_tiebreaker(): void
    {
        $room = Room::factory()->make([
            'lamport_seq' => 5,
            'updated_at' => now()->subSecond(),
        ]);

        // Same seq, newer timestamp
        $this->assertTrue($room->isNewerThan([
            'lamport_seq' => 5,
            'updated_at' => now()->toDateTimeString(),
        ]));

        // Same seq, older timestamp
        $this->assertFalse($room->isNewerThan([
            'lamport_seq' => 5,
            'updated_at' => now()->subMinutes(10)->toDateTimeString(),
        ]));
    }

    #[Test]
    public function default_status_is_vacant_clean(): void
    {
        $this->assertSame(RoomStatus::VACANT_CLEAN, Room::DEFAULT_STATUS);
    }

    #[Test]
    public function status_is_cast_to_enum(): void
    {
        $room = Room::factory()->create(['status' => 'OCCUPIED']);
        $this->assertSame(RoomStatus::OCCUPIED, $room->status);
    }

    #[Test]
    public function bed_type_is_cast_to_enum(): void
    {
        $room = Room::factory()->create(['bed_type' => 'KING']);
        $this->assertSame('KING', $room->bed_type->value);
    }

    #[Test]
    public function soft_deletes_are_enabled(): void
    {
        $room = Room::factory()->create();
        $room->delete();

        $this->assertSoftDeleted('rooms', ['id' => $room->id]);
    }

    #[Test]
    public function category_relationship_is_belongs_to(): void
    {
        $category = \App\Domain\RoomCategory\Models\RoomCategory::factory()->create();
        $room = Room::factory()->create(['room_category_id' => $category->id]);

        $this->assertTrue($room->category->is($category));
    }
}
