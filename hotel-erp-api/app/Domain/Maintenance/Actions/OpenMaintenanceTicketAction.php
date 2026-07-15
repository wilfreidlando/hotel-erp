<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Actions\Inputs\OpenMaintenanceTicketInput;
use App\Domain\Maintenance\Events\MaintenanceTicketOpened;
use App\Domain\Maintenance\Models\MaintenancePriority;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Room\Actions\Inputs\BlockRoomInput;
use App\Domain\Room\Actions\BlockRoomAction;
use App\Domain\Room\Models\BlockReason;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 16 — Open a maintenance ticket.
 *
 * Side effect: sets the room to BLOCKED via BlockRoomAction,
 * reusing the existing LWW + audit trail. This means the room's
 * `blocked_reason` column will be 'MAINTENANCE'.
 *
 * Idempotency: if the room already has an open maintenance ticket,
 * the new ticket is still created (multiple concurrent issues can
 * exist) but the room status is left untouched.
 */
final class OpenMaintenanceTicketAction extends BaseAction
{
    public function __construct(
        private readonly BlockRoomAction $blockRoomAction,
    ) {}

    public function execute(OpenMaintenanceTicketInput $input): MaintenanceTicket
    {
        return $this->transaction(function () use ($input): MaintenanceTicket {
            $room = Room::findOrFail($input->room_id);

            $establishmentId = $room->establishment_id;

            $ticket = MaintenanceTicket::create([
                'room_id' => $room->id,
                'establishment_id' => $establishmentId,
                'status' => MaintenanceTicketStatus::OPEN->value,
                'priority' => MaintenancePriority::tryFrom($input->priority)?->value
                    ?? MaintenancePriority::NORMAL->value,
                'category' => $input->category,
                'title' => $input->title,
                'description' => $input->description,
                'opened_by_user_id' => $input->opened_by_user_id,
                'assigned_to_user_id' => $input->assigned_to_user_id,
                'opened_at' => now(),
            ]);

            // Block the room with reason=MAINTENANCE so housekeeping +
            // reception see the room is out of service. Skip if the room
            // is already blocked — multiple tickets can coexist.
            if (! $room->status->isBlocked()) {
                $this->blockRoomAction->execute($room, new BlockRoomInput(
                    blocked_status: RoomStatus::BLOCKED,
                    block_reason: BlockReason::MAINTENANCE,
                    actor_id: $input->opened_by_user_id,
                    terminal_id: null,
                    reason_note: 'Ticket #' . substr($ticket->id, 0, 8) . ' — ' . $input->title,
                    blocked_until: null,
                    lamport_seq: $input->lamport_seq,
                ));
            }

            $this->emit(new MaintenanceTicketOpened(
                ticket: $ticket->fresh(),
                actorId: $input->opened_by_user_id,
            ));

            return $ticket->fresh();
        });
    }
}
