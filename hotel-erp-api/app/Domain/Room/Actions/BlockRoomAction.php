<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\BlockRoomInput;
use App\Domain\Room\Events\RoomBlocked;
use App\Domain\Room\Events\RoomStatusChanged;
use App\Domain\Room\Exceptions\OutOfOrderReasonRequiredException;
use App\Domain\Room\Exceptions\RoomStatusStaleConflictException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\Room\Models\RoomStatusTransition;
use App\Domain\Room\Models\RoomStatusTransitionKind;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;
use Illuminate\Support\Facades\Log;

/**
 * Blocks a room with a specific reason and optional until-date.
 * Records the transition in history and emits RoomBlocked event.
 */
final class BlockRoomAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(Room $room, BlockRoomInput $input): Room
    {
        // Vol.1 §Module 2 Règle de gestion:
        //   "Le passage au statut 'Hors service' nécessite un motif
        //    obligatoire et une date de retour prévisionnelle."
        if ($input->block_reason->requiresReturnDate() && empty($input->blocked_until)) {
            throw new OutOfOrderReasonRequiredException(
                "Block reason '{$input->block_reason->value}' requires an expected return date (blocked_until)."
            );
        }

        return $this->transaction(function () use ($room, $input): Room {
            // LWW conflict resolution (ADR-0004): if incoming is older than
            // current state, skip the update and return current row. Prevents
            // an offline terminal with a stale "block" from overwriting a
            // newer state (e.g. already unblocked or status changed).
            $incoming = [
                'lamport_seq' => $input->lamport_seq ?? 0,
                'updated_at' => now()->toDateTimeString(),
            ];
            if (! $room->isNewerThan($incoming)) {
                throw new RoomStatusStaleConflictException(
                    "Block request rejected: incoming lamport_seq ({$incoming['lamport_seq']}) is not newer than current ({$room->lamport_seq})."
                );
            }

            $previousStatusEnum = $room->status;
            $previousStatus = $previousStatusEnum->value;
            $blockedStatus = $input->blocked_status;
            $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');

            $room->update([
                'status' => $blockedStatus,
                'blocked_reason' => $input->block_reason->value,
                'blocked_until' => $input->blocked_until,
                'expected_return_at' => $input->block_reason->requiresReturnDate()
                    ? $input->blocked_until
                    : null,
                'lamport_seq' => $lamportSeq,
                'synced_at' => now(),
            ]);

            // M2-É4 — classifier la transition (block, unblock, out_of_*).
            // Chantier 5, Lot 5 — `classify()` attend l'enum `RoomStatus`,
            // pas sa forme chaîne (`$previousStatus` en portait une
            // depuis sa capture ligne au-dessus) : plantait sur CHAQUE
            // appel de `BlockRoomAction` (TypeError). Bug trouvé en
            // vérifiant le blocage de chambre par un ticket de
            // maintenance critique — travail concurrent au chantier 5,
            // corrigé au plus court sans toucher à l'intention du
            // classement (M2-É4).
            $transitionKind = RoomStatusTransition::classify($previousStatusEnum, $blockedStatus);
            if ($transitionKind === RoomStatusTransitionKind::UNUSUAL) {
                Log::warning('room.status.unusual_block_transition', [
                    'room_id' => $room->id,
                    'establishment_id' => $room->establishment_id,
                    'from' => $previousStatus,
                    'to' => $blockedStatus->value,
                    'reason' => $input->block_reason->value,
                    'actor_id' => $input->actor_id,
                ]);
            }

            RoomStatusHistory::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'previous_status' => $previousStatus,
                'new_status' => $blockedStatus->value,
                'changed_by_user_id' => $input->actor_id,
                'terminal_id' => $input->terminal_id,
                'reason' => $input->block_reason->value.($input->reason_note ? ': '.$input->reason_note : ''),
                'transition_kind' => $transitionKind->value,
                'changed_at' => now(),
            ]);

            $room = $room->fresh();

            $this->emit(new RoomBlocked(
                room: $room,
                actorId: $input->actor_id,
                reason: $input->block_reason->value.($input->reason_note ? ': '.$input->reason_note : ''),
                blockedUntil: $input->blocked_until,
            ));

            $this->emit(new RoomStatusChanged(
                room: $room,
                previousStatus: $previousStatus,
                newStatus: $blockedStatus->value,
                actorId: $input->actor_id,
                terminalId: $input->terminal_id,
                reason: $input->block_reason->value.($input->reason_note ? ': '.$input->reason_note : ''),
            ));

            return $room;
        });
    }
}
