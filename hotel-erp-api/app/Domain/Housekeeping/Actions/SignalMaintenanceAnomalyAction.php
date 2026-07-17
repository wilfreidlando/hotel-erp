<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Maintenance\Actions\Inputs\OpenMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\OpenMaintenanceTicketAction;
use App\Domain\Maintenance\Models\MaintenancePriority;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Vol.1 §Module 15 — Signal a maintenance anomaly from a task.
 *
 * CDC M16 case: "L'agent nettoie une chambre et constate un robinet
 * qui fuit ; il signale l'anomalie depuis son interface terrain
 * (Module 16, Maintenance)."
 *
 * Effect:
 *   - Calls `OpenMaintenanceTicketAction` (Module 16) to create a
 *     NORMAL-priority ticket — this side-effect lives entirely in
 *     Module 16 (room is blocked, ticket is OPEN, audit row).
 *   - Stamps the resulting ticket's id on the housekeeping task
 *     (`maintenance_ticket_id`) so the UI can show "Anomalie M16
 *     signalée" in the task detail.
 *
 * Allowed from any non-terminal state — the agent can flag an issue
 * mid-clean (IN_PROGRESS) or after completion (COMPLETED).
 */
final class SignalMaintenanceAnomalyAction extends BaseAction
{
    public function __construct(
        private readonly OpenMaintenanceTicketAction $openTicket,
    ) {}

    public function execute(
        HousekeepingTask $task,
        string $actorId,
        string $title,
        string $description,
    ): HousekeepingTask {
        if ($task->is_terminal) {
            throw new InvalidHousekeepingTransitionException(
                "Cannot signal anomaly on a terminal task (status '{$task->status}')."
            );
        }

        return $this->transaction(function () use ($task, $actorId, $title, $description): HousekeepingTask {
            $ticket = $this->openTicket->execute(new OpenMaintenanceTicketInput(
                room_id: $task->room_id,
                opened_by_user_id: $actorId,
                title: $title,
                description: $description,
                priority: MaintenancePriority::NORMAL->value,
                // The anomaly is "discovered by housekeeping" — we forward
                // the task id in the category for now (the user can
                // refine in a future sprint).
                category: 'housekeeping_anomaly',
                assigned_to_user_id: null,
                lamport_seq: null,
            ));

            $task->update([
                'maintenance_ticket_id' => $ticket->id,
                // We do NOT touch the task status — the housekeeping
                // task remains in progress; the maintenance ticket is
                // a parallel track. Operators can choose to either
                // continue the clean (work around the issue) or
                // cancel the task (let maintenance do it first).
                'notes' => $task->notes
                    ? $task->notes . "\nAnomalie signalée : " . $title
                    : "Anomalie signalée : " . $title,
            ]);

            return $task->fresh();
        });
    }
}
