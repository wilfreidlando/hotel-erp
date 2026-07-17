<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingTaskReassigned;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 15 — Re-assign a task to a different agent.
 *
 * No state-machine constraint: reassignment is allowed at any
 * non-terminal state. The new assignee is recorded; the previous
 * one is captured in the event for the audit trail.
 */
final class ReassignHousekeepingTaskAction extends BaseAction
{
    public function execute(
        HousekeepingTask $task,
        string $actorId,
        ?string $newAssigneeId,
    ): HousekeepingTask {
        return $this->transaction(function () use ($task, $actorId, $newAssigneeId): HousekeepingTask {
            $previousAssigneeId = $task->assigned_to_user_id;

            $task->update([
                'assigned_to_user_id' => $newAssigneeId,
                'assigned_by_user_id' => $actorId,
            ]);

            $this->emit(new HousekeepingTaskReassigned(
                task: $task->fresh(),
                actorId: $actorId,
                previousAssigneeId: $previousAssigneeId,
            ));

            return $task->fresh();
        });
    }
}
