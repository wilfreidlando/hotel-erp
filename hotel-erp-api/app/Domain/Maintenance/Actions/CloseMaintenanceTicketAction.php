<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Actions\Inputs\CloseMaintenanceTicketInput;
use App\Domain\Maintenance\Events\MaintenanceTicketClosed;
use App\Domain\Maintenance\Exceptions\InvalidMaintenanceTicketTransitionException;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Room\Actions\Inputs\UnblockRoomInput;
use App\Domain\Room\Actions\UnblockRoomAction;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 16 — Close a maintenance ticket.
 *
 * Side effect: if no other maintenance ticket is still open for the
 * same room, the room is unblocked (status → VACANT_CLEAN) via
 * UnblockRoomAction. Otherwise, the room stays blocked and the next
 * ticket must be closed separately.
 */
final class CloseMaintenanceTicketAction extends BaseAction
{
    public function __construct(
        private readonly UnblockRoomAction $unblockRoomAction,
    ) {}

    public function execute(MaintenanceTicket $ticket, CloseMaintenanceTicketInput $input): MaintenanceTicket
    {
        return $this->transaction(function () use ($ticket, $input): MaintenanceTicket {
            $current = $ticket->statusEnum();

            // Chantier 5, Lot 5 — rejeu idempotent (voir
            // StartMaintenanceTicketAction pour le raisonnement
            // complet). Particulièrement important ici : sans cette
            // garde, un rejeu écrasait `closed_at`/`resolution_note`
            // avec les valeurs de la tentative rejouée — un fait déjà
            // écrit ne se réécrit jamais (`.claude/rules/service.md`).
            if ($current === MaintenanceTicketStatus::CLOSED) {
                return $ticket;
            }

            if (! $current->canTransitionTo(MaintenanceTicketStatus::CLOSED)) {
                throw new InvalidMaintenanceTicketTransitionException(
                    "Cannot close ticket in status '{$current->value}'."
                );
            }

            $ticket->update([
                'status' => MaintenanceTicketStatus::CLOSED->value,
                'closed_at' => now(),
                'closed_by_user_id' => $input->closed_by_user_id,
                // Chantier 5, Lot 5 — un `close` sans note ne doit pas
                // effacer celle déjà écrite par `resolve` : un fait
                // écrit ne se réécrit jamais (`.claude/rules/service.md`).
                // Seule une note explicitement fournie ici la remplace.
                'resolution_note' => $input->resolution_note ?? $ticket->resolution_note,
            ]);

            // Unblock the room only if no other ticket is still open
            // AND the room is currently `BLOCKED` (le seul statut
            // qu'un ticket critique peut avoir posé — Chantier 16
            // Vague 2, M16-3). Un déblocage depuis `OUT_OF_SERVICE`
            // ou `OUT_OF_ORDER` reste manuel (M16-8 : validation
            // technique séparée, cf. M16-Q1 dans la fiche module).
            //
            // Garde supplémentaire : on ne débloque jamais une
            // chambre occupée. Un client présent (`OCCUPIED_*`) ne
            // doit pas être écrasé par un déblocage maintenance.
            $otherOpen = MaintenanceTicket::query()
                ->where('room_id', $ticket->room_id)
                ->where('id', '!=', $ticket->id)
                ->whereIn('status', [
                    MaintenanceTicketStatus::OPEN->value,
                    MaintenanceTicketStatus::IN_PROGRESS->value,
                    MaintenanceTicketStatus::RESOLVED->value,
                ])
                ->exists();

            if (! $otherOpen) {
                $room = Room::find($ticket->room_id);
                if ($room && $room->status === RoomStatus::BLOCKED && ! $room->status->isOccupied()) {
                    $this->unblockRoomAction->execute($room, new UnblockRoomInput(
                        actor_id: $input->closed_by_user_id,
                        target_status: RoomStatus::VACANT_CLEAN,
                        terminal_id: null,
                        reason: 'Ticket #' . substr($ticket->id, 0, 8) . ' closed.',
                        // Sans valeur, `UnblockRoomAction` retombait sur
                        // 0 — toujours plus ancien que le lamport_seq
                        // réel de la chambre, donc rejeté comme conflit
                        // périmé à chaque déblocage (chantier 5, Lot 5).
                        // `+1` (voir OpenMaintenanceTicketAction) pour
                        // ne jamais dépendre du départage par
                        // horodatage à la seconde près.
                        lamport_seq: $room->lamport_seq + 1,
                    ));
                }
            }

            $this->emit(new MaintenanceTicketClosed(
                ticket: $ticket->fresh(),
                actorId: $input->closed_by_user_id,
            ));

            return $ticket->fresh();
        });
    }
}
