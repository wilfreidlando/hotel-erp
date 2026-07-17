<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingTaskCancelled;
use App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 15 — Cancel a task (any non-terminal → CANCELLED).
 */
final class CancelHousekeepingTaskAction extends BaseAction
{
    public function execute(
        HousekeepingTask $task,
        string $actorId,
        ?string $reason = null,
    ): HousekeepingTask {
        return $this->transaction(function () use ($task, $actorId, $reason): HousekeepingTask {
            if (! $task->statusEnum()->canTransitionTo(HousekeepingTaskStatus::CANCELLED)) {
                throw new InvalidHousekeepingTransitionException(
                    "Cannot cancel task in status '{$task->status}'."
                );
            }

            $task->update([
                'status' => HousekeepingTaskStatus::CANCELLED->value,
                'notes' => $reason ? ($task->notes . "\nCancellation: " . $reason) : $task->notes,
            ]);

            $this->emit(new HousekeepingTaskCancelled(
                task: $task->fresh(),
                actorId: $actorId,
                reason: $reason,
            ));

            return $task->fresh();
        });
    }
}
