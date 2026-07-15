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

            if (! $current->canTransitionTo(MaintenanceTicketStatus::CLOSED)) {
                throw new InvalidMaintenanceTicketTransitionException(
                    "Cannot close ticket in status '{$current->value}'."
                );
            }

            $ticket->update([
                'status' => MaintenanceTicketStatus::CLOSED->value,
                'closed_at' => now(),
                'closed_by_user_id' => $input->closed_by_user_id,
                'resolution_note' => $input->resolution_note,
            ]);

            // Unblock the room only if no other ticket is still open.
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
                        actor_id: $input->closed_by_user_id,
                        target_status: RoomStatus::VACANT_CLEAN,
                        terminal_id: null,
                        reason: 'Ticket #' . substr($ticket->id, 0, 8) . ' closed.',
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
