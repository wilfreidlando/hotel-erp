<?php

declare(strict_types=1);

namespace App\Listeners\Housekeeping;

use App\Domain\Housekeeping\Events\HousekeepingTaskStarted;
use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Exceptions\InvalidRoomStatusTransitionException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseListener;
use App\Support\Lamport\LamportClock;

/**
 * Chantier 17 — Vague 2 (M2-É3) : démarre l'état « en cours de
 * nettoyage » dès qu'une tâche de ménage est prise en charge.
 *
 * Ce listener fait passer la chambre de `vacant_dirty` à
 * `cleaning_in_progress` quand l'agent démarre la tâche. La
 * transition est idempotente : si la chambre n'est pas en
 * `vacant_dirty` (par exemple si elle est déjà en `cleaning_in_progress`
 * suite à un double-start, ou si elle a été basculée hors service
 * entre-temps), l'événement est ignoré.
 *
 * Côté UI, cet état permet à la gouvernante de distinguer une
 * chambre « pas commenceée » d'une chambre « en cours ». Sans cet
 * état, le plan des chambres ne reflète pas la réalité du terrain
 * (cf. écart M2-É3, fiche M2 §Modèle de statut).
 *
 * Référence : ADR-0046 §3.2, D-061bis.
 */
final class TransitionRoomToCleaningOnTaskStart extends BaseListener
{
    public function __construct(
        private readonly ChangeRoomStatusAction $changeStatus,
        private readonly LamportClock $lamportClock,
    ) {}

    public function handle(HousekeepingTaskStarted $event): void
    {
        $task = $event->task;
        $roomId = $task->room_id;

        if ($roomId === null) {
            return; // tâche non rattachée à une chambre (cas limite)
        }

        $room = Room::query()->find($roomId);
        if ($room === null) {
            return;
        }

        // Idempotence : on ne transitionne que depuis vacant_dirty.
        // Si la chambre est déjà cleaning_in_progress (double-start
        // par erreur d'UI), on ne fait rien — l'invariant est déjà
        // tenu.
        if ($room->status !== RoomStatus::VACANT_DIRTY) {
            return;
        }

        try {
            $this->changeStatus->execute(
                room: $room,
                input: new ChangeRoomStatusInput(
                    new_status: RoomStatus::CLEANING_IN_PROGRESS,
                    actor_id: $event->actorId,
                    terminal_id: null,
                    reason: sprintf('Housekeeping task %s started', substr($task->id, 0, 8)),
                    lamport_seq: $this->lamportClock->next($room->establishment_id, 'rooms'),
                ),
            );
        } catch (InvalidRoomStatusTransitionException) {
            // Concurrence : un autre processus a transitionné la chambre
            // entre la lecture et l'écriture. L'invariant est tenu par
            // la base (CHECK constraint) — on abandonne silencieusement.
        }
    }
}