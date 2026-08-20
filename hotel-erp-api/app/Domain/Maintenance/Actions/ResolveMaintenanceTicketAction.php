<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Events\MaintenanceTicketResolved;
use App\Domain\Maintenance\Exceptions\InvalidMaintenanceTicketTransitionException;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Vol.1 §Module 16 -- Mark a maintenance ticket as RESOLVED.
 *
 * Side-effect: emits {@see MaintenanceTicketResolved}. Permitted from
 * IN_PROGRESS (per {@see MaintenanceTicketStatus::canTransitionTo()}).
 * `resolved_at` is stamped automatically.
 *
 * The room stays BLOCKED -- the {@see CloseMaintenanceTicketAction}
 * is the one that unblocks the room once the operator is satisfied
 * with the fix.
 */
final class ResolveMaintenanceTicketAction extends BaseAction
{
    public function execute(
        MaintenanceTicket $ticket,
        string $actorId,
        ?string $resolutionNote = null,
    ): MaintenanceTicket {
        return $this->transaction(function () use ($ticket, $actorId, $resolutionNote): MaintenanceTicket {
            $current = $ticket->statusEnum();

            // Chantier 5, Lot 5 — rejeu idempotent (voir
            // StartMaintenanceTicketAction pour le raisonnement complet).
            if ($current === MaintenanceTicketStatus::RESOLVED) {
                return $ticket;
            }

            if (! $current->canTransitionTo(MaintenanceTicketStatus::RESOLVED)) {
                throw new InvalidMaintenanceTicketTransitionException(
                    "Cannot resolve ticket in status '{$current->value}'."
                );
            }

            $ticket->update([
                'status' => MaintenanceTicketStatus::RESOLVED->value,
                'resolved_at' => now(),
                'resolution_note' => $resolutionNote,
            ]);

            $this->emit(new MaintenanceTicketResolved(
                ticket: $ticket->fresh(),
                actorId: $actorId,
            ));

            return $ticket->fresh();
        }) ?? throw new RuntimeException('Failed to resolve maintenance ticket.');
    }
}
