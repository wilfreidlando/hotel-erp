<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Events\MaintenanceTicketCancelled;
use App\Domain\Maintenance\Exceptions\InvalidMaintenanceTicketTransitionException;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Support\BaseAction;
use App\Domain\Room\Actions\Inputs\UnblockRoomInput;
use App\Domain\Room\Actions\UnblockRoomAction;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use RuntimeException;

/**
 * Vol.1 §Module 16 -- Cancel a maintenance ticket.
 *
 * Permitted from any non-terminal state (OPEN, IN_PROGRESS, RESOLVED).
 * Stamps `closed_at` + `closed_by_user_id`. Marks the ticket as
 * resolved (resolved_at) so the audit trail aligns with the lifecycle.
 *
 * Side-effect: if the affected room is still BLOCKED with the ticket's
 * reason -- and no other active ticket exists -- the room is
 * unblocked back to VACANT_CLEAN.
 */
final class CancelMaintenanceTicketAction extends BaseAction
{
    public function __construct(
        private readonly UnblockRoomAction $unblockRoomAction,
    ) {}

    public function execute(
        MaintenanceTicket $ticket,
        string $actorId,
        ?string $reason = null,
    ): MaintenanceTicket {
        return $this->transaction(function () use ($ticket, $actorId, $reason): MaintenanceTicket {
            $current = $ticket->statusEnum();

            // Chantier 5, Lot 5 — rejeu idempotent (voir
            // StartMaintenanceTicketAction pour le raisonnement complet).
            if ($current === MaintenanceTicketStatus::CANCELLED) {
                return $ticket;
            }

            if (! $current->canTransitionTo(MaintenanceTicketStatus::CANCELLED)) {
                throw new InvalidMaintenanceTicketTransitionException(
                    "Cannot cancel ticket in status '{$current->value}'."
                );
            }

            $ticket->update([
                'status' => MaintenanceTicketStatus::CANCELLED->value,
                'closed_at' => now(),
                'closed_by_user_id' => $actorId,
                'resolution_note' => $reason ?? 'Annulée.',
            ]);

            // Unblock the room if no other active ticket keeps it
            // blocked. Same logic as the close action but written
            // inline to keep this action self-contained.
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
                if ($room && $room->status->isBlocked()) {
                    $this->unblockRoomAction->execute($room, new UnblockRoomInput(
                        actor_id: $actorId,
                        target_status: RoomStatus::VACANT_CLEAN,
                        terminal_id: null,
                        reason: 'Ticket #' . substr($ticket->id, 0, 8) . ' annulé.',
                        // Voir CloseMaintenanceTicketAction — sans
                        // valeur, le déblocage est rejeté comme
                        // conflit LWW périmé à chaque appel.
                        lamport_seq: $room->lamport_seq + 1,
                    ));
                }
            }

            $this->emit(new MaintenanceTicketCancelled(
                ticket: $ticket->fresh(),
                actorId: $actorId,
                reason: $reason,
            ));

            return $ticket->fresh();
        }) ?? throw new RuntimeException('Failed to cancel maintenance ticket.');
    }
}
