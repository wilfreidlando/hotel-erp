<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingTaskInspected;
use App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 15 — Inspection qualité (COMPLETED → INSPECTED).
 *
 * Run by the gouvernante after walking the room. Terminal state for
 * the task lifecycle.
 */
final class InspectHousekeepingTaskAction extends BaseAction
{
    public function execute(
        HousekeepingTask $task,
        string $actorId,
        ?string $inspectionNotes = null,
    ): HousekeepingTask {
        return $this->transaction(function () use ($task, $actorId, $inspectionNotes): HousekeepingTask {
            if (! $task->statusEnum()->canTransitionTo(HousekeepingTaskStatus::INSPECTED)) {
                throw new InvalidHousekeepingTransitionException(
                    "Cannot inspect task in status '{$task->status}'."
                );
            }

            $task->update([
                'status' => HousekeepingTaskStatus::INSPECTED->value,
                'inspected_at' => now(),
                'inspected_by_user_id' => $actorId,
                'inspection_notes' => $inspectionNotes,
            ]);

            $this->emit(new HousekeepingTaskInspected(
                task: $task->fresh(),
                actorId: $actorId,
            ));

            return $task->fresh();
        });
    }
}
