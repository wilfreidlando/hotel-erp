<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\MarkHousekeepingDoneInput;
use App\Domain\Room\Events\HousekeepingCompleted;
use App\Domain\Room\Exceptions\InvalidRoomStatusTransitionException;
use App\Domain\Room\Exceptions\RoomStatusStaleConflictException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;
use Illuminate\Support\Carbon;

/**
 * Marks a room as cleaned by the housekeeping team.
 *
 * Vol.1 §Module 2:
 *   "Le statut d'une chambre change automatiquement selon les
 *    événements du séjour (check-in, check-out, signalement
 *    ménage)."
 *
 * Behavior:
 *   - Validates the current status (must be vacant_dirty OR
 *     cleaning_in_progress — Chantier 17 Vague 2).
 *   - Records the actual time spent (for housekeeping KPI).
 *   - Moves the room to vacant_clean and emits
 *     {@see HousekeepingCompleted}.
 */
final class MarkHousekeepingDoneAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(MarkHousekeepingDoneInput $input): Room
    {
        return $this->transaction(function () use ($input): Room {
            $room = Room::findOrFail($input->room_id);

            // LWW conflict resolution (ADR-0004): if incoming is older than
            // current state, reject. Prevents a stale offline terminal's
            // housekeeping signal from overwriting a newer state change
            // (e.g. room already marked OUT_OF_ORDER by tech service).
            $incoming = [
                'lamport_seq' => $input->lamport_seq ?? 0,
                'updated_at' => Carbon::now()->toDateTimeString(),
            ];
            if (! $room->isNewerThan($incoming)) {
                throw new RoomStatusStaleConflictException(
                    "Housekeeping request rejected: incoming lamport_seq ({$incoming['lamport_seq']}) is not newer than current ({$room->lamport_seq})."
                );
            }

            // Chantier 17 — Vague 2 (M2-É3) : la chambre peut être
            // marquée propre depuis `vacant_dirty` (signalement direct
            // sans tâche) ou depuis `cleaning_in_progress` (tâche
            // démarrée puis terminée — le listener de `HousekeepingTaskStarted`
            // a fait la transition). Toute autre provenance est une
            // incohérence qui doit être signalée, pas silencieusement
            // écrasée.
            if (! in_array($room->status, [RoomStatus::VACANT_DIRTY, RoomStatus::CLEANING_IN_PROGRESS], true)) {
                throw new InvalidRoomStatusTransitionException(
                    "Room cannot be marked as cleaned from status '{$room->status->value}'."
                );
            }

            $previousStatus = $room->status->value;
            $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');

            $room->update([
                'status' => RoomStatus::VACANT_CLEAN,
                'last_housekeeping_at' => Carbon::now(),
                'lamport_seq' => $lamportSeq,
                'synced_at' => Carbon::now(),
            ]);

            RoomStatusHistory::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'previous_status' => $previousStatus,
                'new_status' => RoomStatus::VACANT_CLEAN->value,
                'changed_by_user_id' => $input->actor_id,
                'terminal_id' => $input->terminal_id,
                'reason' => $input->notes,
                'changed_at' => Carbon::now(),
            ]);

            $room = $room->fresh();

            $this->emit(new HousekeepingCompleted(
                room: $room,
                actualMinutes: $input->actual_minutes,
                actorId: $input->actor_id,
            ));

            return $room;
        });
    }
}
