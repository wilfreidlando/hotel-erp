<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\UnblockRoomInput;
use App\Domain\Room\Events\RoomStatusChanged;
use App\Domain\Room\Events\RoomUnblocked;
use App\Domain\Room\Exceptions\RoomStatusStaleConflictException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Unblocks a room and returns it to the specified target status
 * (defaults to VACANT_CLEAN).
 *
 * Vol.1 §Module 2 ADR-0004: LWW conflict resolution via Lamport clock.
 */
final class UnblockRoomAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(Room $room, UnblockRoomInput $input): Room
    {
        return $this->transaction(function () use ($room, $input): Room {
            // LWW conflict resolution (ADR-0004): if incoming is older than
            // current state, reject the unblock. Prevents a stale offline
            // terminal from unblocking a room that was re-blocked more
            // recently.
            $incoming = [
                'lamport_seq' => $input->lamport_seq ?? 0,
                'updated_at' => now()->toDateTimeString(),
            ];
            if (! $room->isNewerThan($incoming)) {
                throw new RoomStatusStaleConflictException(
                    "Unblock request rejected: incoming lamport_seq ({$incoming['lamport_seq']}) is not newer than current ({$room->lamport_seq})."
                );
            }

            if (! $room->status->isBlocked()) {
                return $room; // already unblocked
            }

            $previousStatus = $room->status->value;
            $targetStatus = $input->target_status;
            $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');

            $room->update([
                'status' => $targetStatus,
                'blocked_reason' => null,
                'blocked_until' => null,
                'lamport_seq' => $lamportSeq,
                'synced_at' => now(),
            ]);

            RoomStatusHistory::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'previous_status' => $previousStatus,
                'new_status' => $targetStatus->value,
                'changed_by_user_id' => $input->actor_id,
                'terminal_id' => $input->terminal_id,
                'reason' => $input->reason ?? 'Room unblocked',
                'changed_at' => now(),
            ]);

            $room = $room->fresh();

            $this->emit(new RoomUnblocked(
                room: $room,
                previousStatus: $previousStatus,
                actorId: $input->actor_id,
            ));

            $this->emit(new RoomStatusChanged(
                room: $room,
                previousStatus: $previousStatus,
                newStatus: $targetStatus->value,
                actorId: $input->actor_id,
                terminalId: $input->terminal_id,
                reason: $input->reason ?? 'Room unblocked',
            ));

            return $room;
        });
    }
}
