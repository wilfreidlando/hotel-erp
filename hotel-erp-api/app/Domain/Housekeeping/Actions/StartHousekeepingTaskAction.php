<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingTaskStarted;
use App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 15 — Mark a task IN_PROGRESS (PENDING → IN_PROGRESS).
 */
final class StartHousekeepingTaskAction extends BaseAction
{
    public function execute(HousekeepingTask $task, string $actorId): HousekeepingTask
    {
        return $this->transaction(function () use ($task, $actorId): HousekeepingTask {
            if (! $task->statusEnum()->canTransitionTo(HousekeepingTaskStatus::IN_PROGRESS)) {
                throw new InvalidHousekeepingTransitionException(
                    "Cannot start task in status '{$task->status}'."
                );
            }

            $task->update([
                'status' => HousekeepingTaskStatus::IN_PROGRESS->value,
                'started_at' => now(),
            ]);

            $this->emit(new HousekeepingTaskStarted(
                task: $task->fresh(),
                actorId: $actorId,
            ));

            return $task->fresh();
        });
    }
}
