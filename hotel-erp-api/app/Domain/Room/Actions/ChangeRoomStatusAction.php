<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Events\RoomStatusChanged;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\Room\Models\RoomStatusTransition;
use App\Domain\Room\Models\RoomStatusTransitionKind;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;
use Illuminate\Support\Facades\Log;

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
            $previousStatusEnum = $room->status;
            $previousStatus = $previousStatusEnum->value;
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

            // M2-É4 — classifier la transition pour l'analyse BI.
            // Toute transition inhabituelle est tracée en
            // `RoomStatusTransitionKind::Unusual` et journalisée au
            // niveau `warning` — pas une erreur, un signal à
            // inspecter (Q2 fiche M2).
            // Chantier 5, Lot 5 — même correctif que BlockRoomAction :
            // `classify()` attend l'enum, pas la chaîne.
            $transitionKind = RoomStatusTransition::classify($previousStatusEnum, $newStatus);
            if ($transitionKind === RoomStatusTransitionKind::UNUSUAL) {
                Log::warning('room.status.unusual_transition', [
                    'room_id' => $room->id,
                    'establishment_id' => $room->establishment_id,
                    'from' => $previousStatus,
                    'to' => $newStatus->value,
                    'actor_id' => $input->actor_id,
                    'terminal_id' => $input->terminal_id,
                ]);
            }

            // Record in immutable history table
            RoomStatusHistory::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus->value,
                'changed_by_user_id' => $input->actor_id,
                'terminal_id' => $input->terminal_id,
                'reason' => $input->reason,
                'transition_kind' => $transitionKind->value,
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
