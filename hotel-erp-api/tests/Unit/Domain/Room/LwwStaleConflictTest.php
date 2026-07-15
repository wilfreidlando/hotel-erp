<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Room;

use App\Domain\Room\Actions\BlockRoomAction;
use App\Domain\Room\Actions\Inputs\BlockRoomInput;
use App\Domain\Room\Exceptions\RoomStatusStaleConflictException;
use App\Domain\Room\Models\BlockReason;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifies the B-3 LWW fix: stale incoming writes are rejected with
 * {@see RoomStatusStaleConflictException}. This is the offline-first
 * safety net (ADR-0004) — a sync from an offline terminal with stale
 * data must NOT overwrite a newer state.
 *
 * Only the rejection path is tested here; the success path requires a
 * working LamportClock (Redis + lamport_counters table) which is
 * covered by the integration smoke tests in RoomApiTest.
 */
final class LwwStaleConflictTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function block_with_stale_lamport_is_rejected(): void
    {
        $room = Room::factory()->create(['lamport_seq' => 10]);

        $input = new BlockRoomInput(
            blocked_status: RoomStatus::BLOCKED_OTHER,
            block_reason: BlockReason::OTHER,
            actor_id: '01928e8c-7b9e-7000-8000-000000000001',
            terminal_id: null,
            reason_note: 'Test stale block',
            blocked_until: null,
            lamport_seq: 5, // older than current 10
        );

        $action = app(BlockRoomAction::class);

        $this->expectException(RoomStatusStaleConflictException::class);
        $action->execute($room, $input);
    }
}
