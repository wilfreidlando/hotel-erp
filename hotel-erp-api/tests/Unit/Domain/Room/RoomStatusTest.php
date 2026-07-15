<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Room;

use App\Domain\Room\Models\RoomStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RoomStatusTest extends TestCase
{
    #[Test]
    public function all_status_values_are_defined(): void
    {
        $values = array_column(RoomStatus::cases(), 'value');

        $this->assertContains('OCCUPIED', $values);
        $this->assertContains('VACANT_DIRTY', $values);
        $this->assertContains('VACANT_CLEAN', $values);
        $this->assertContains('VACANT_INSPECTED', $values);
        $this->assertContains('BLOCKED_MAINTENANCE', $values);
        $this->assertContains('BLOCKED_CLEANING', $values);
        $this->assertContains('BLOCKED_OTHER', $values);
        $this->assertContains('OUT_OF_ORDER', $values);
        $this->assertCount(8, $values);
    }

    #[Test]
    public function vacant_clean_and_inspected_are_available(): void
    {
        $this->assertTrue(RoomStatus::VACANT_CLEAN->isAvailable());
        $this->assertTrue(RoomStatus::VACANT_INSPECTED->isAvailable());
        $this->assertFalse(RoomStatus::OCCUPIED->isAvailable());
        $this->assertFalse(RoomStatus::VACANT_DIRTY->isAvailable());
    }

    #[Test]
    public function only_occupied_is_occupied(): void
    {
        $this->assertTrue(RoomStatus::OCCUPIED->isOccupied());
        $this->assertFalse(RoomStatus::VACANT_CLEAN->isOccupied());
        $this->assertFalse(RoomStatus::BLOCKED_MAINTENANCE->isOccupied());
    }

    #[Test]
    public function blocked_statuses_return_true_for_is_blocked(): void
    {
        $this->assertTrue(RoomStatus::BLOCKED_MAINTENANCE->isBlocked());
        $this->assertTrue(RoomStatus::BLOCKED_CLEANING->isBlocked());
        $this->assertTrue(RoomStatus::BLOCKED_OTHER->isBlocked());
        $this->assertTrue(RoomStatus::OUT_OF_ORDER->isBlocked());
        $this->assertFalse(RoomStatus::VACANT_CLEAN->isBlocked());
    }

    #[Test]
    public function labels_are_human_readable(): void
    {
        $this->assertEquals('Occupied', RoomStatus::OCCUPIED->label());
        $this->assertEquals('Vacant – Dirty', RoomStatus::VACANT_DIRTY->label());
        $this->assertEquals('Vacant – Clean', RoomStatus::VACANT_CLEAN->label());
        $this->assertEquals('Maintenance', RoomStatus::BLOCKED_MAINTENANCE->label());
        $this->assertEquals('Out of Order', RoomStatus::OUT_OF_ORDER->label());
    }

    #[Test]
    public function colors_return_valid_hex_strings(): void
    {
        foreach (RoomStatus::cases() as $status) {
            $color = $status->color();
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $color);
        }
    }

    #[Test]
    public function can_cast_from_string(): void
    {
        $status = RoomStatus::from('OCCUPIED');
        $this->assertSame(RoomStatus::OCCUPIED, $status);
    }

    #[Test]
    public function try_from_returns_null_for_invalid(): void
    {
        $status = RoomStatus::tryFrom('INVALID');
        $this->assertNull($status);
    }
}
