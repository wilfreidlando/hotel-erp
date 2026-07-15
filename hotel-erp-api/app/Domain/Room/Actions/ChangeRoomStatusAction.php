<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Events\RoomStatusChanged;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Changes a room's status and records the transition in history.
 * Updates the Lamport clock for LWW conflict resolution.
 */
final class ChangeRoomStatusAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(Room $room, ChangeRoomStatusInput $input): Room
    {
        return $this->transaction(function () use ($room, $input): Room {
            $previousStatus = $room->status->value;
            $newStatus = $input->new_status;

            // LWW: skip if incoming lamport_seq is not newer
            $incoming = [
                'lamport_seq' => $input->lamport_seq ?? 0,
                'updated_at' => now()->toDateTimeString(),
            ];

            if (! $room->isNewerThan($incoming)) {
                // Concurrent or older update — skip, return current state
                return $room->fresh();
            }

            $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');

            $room->update([
                'status' => $newStatus,
                'lamport_seq' => $lamportSeq,
                'synced_at' => now(),
            ]);

            // Record in immutable history table
            RoomStatusHistory::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus->value,
                'changed_by_user_id' => $input->actor_id,
                'terminal_id' => $input->terminal_id,
                'reason' => $input->reason,
                'changed_at' => now(),
            ]);

            $room = $room->fresh();

            $this->emit(new RoomStatusChanged(
                room: $room,
                previousStatus: $previousStatus,
                newStatus: $newStatus->value,
                actorId: $input->actor_id,
                terminalId: $input->terminal_id,
                reason: $input->reason,
            ));

            return $room;
        });
    }
}
