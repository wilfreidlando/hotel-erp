<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Events\MaintenanceTicketStarted;
use App\Domain\Maintenance\Exceptions\InvalidMaintenanceTicketTransitionException;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Vol.1 §Module 16 -- Mark a maintenance ticket as IN_PROGRESS.
 *
 * Side-effect: emits {@see MaintenanceTicketStarted}. Allowed from
 * OPEN (the only valid source state per {@see MaintenanceTicketStatus::canTransitionTo()}).
 */
final class StartMaintenanceTicketAction extends BaseAction
{
    public function execute(MaintenanceTicket $ticket, string $actorId): MaintenanceTicket
    {
        return $this->transaction(function () use ($ticket, $actorId): MaintenanceTicket {
            $current = $ticket->statusEnum();

            if (! $current->canTransitionTo(MaintenanceTicketStatus::IN_PROGRESS)) {
                throw new InvalidMaintenanceTicketTransitionException(
                    "Cannot start ticket in status '{$current->value}'."
                );
            }

            $ticket->update([
                'status' => MaintenanceTicketStatus::IN_PROGRESS->value,
            ]);

            $this->emit(new MaintenanceTicketStarted(
                ticket: $ticket->fresh(),
                actorId: $actorId,
            ));

            return $ticket->fresh();
        }) ?? throw new RuntimeException('Failed to start maintenance ticket.');
    }
}
