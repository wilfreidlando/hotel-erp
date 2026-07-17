<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingTaskCompleted;
use App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 15 — Mark a task COMPLETED (IN_PROGRESS → COMPLETED).
 *
 * Side-effect: invokes the existing `MarkHousekeepingDoneAction`
 * which moves the room from `vacant_dirty` to `vacant_clean` (and
 * stamps `last_housekeeping_at`). This is intentional — the room
 * status reflects reality, and the inspection step is a separate
 * quality-control check that happens AFTER the agent's work.
 */
final class CompleteHousekeepingTaskAction extends BaseAction
{
    public function __construct(
        private readonly \App\Domain\Room\Actions\MarkHousekeepingDoneAction $markDone,
    ) {}

    public function execute(
        HousekeepingTask $task,
        string $actorId,
        int $actualMinutes,
        ?string $notes = null,
    ): HousekeepingTask {
        return $this->transaction(function () use ($task, $actorId, $actualMinutes, $notes): HousekeepingTask {
            if (! $task->statusEnum()->canTransitionTo(HousekeepingTaskStatus::COMPLETED)) {
                throw new InvalidHousekeepingTransitionException(
                    "Cannot complete task in status '{$task->status}'."
                );
            }

            $task->update([
                'status' => HousekeepingTaskStatus::COMPLETED->value,
                'completed_at' => now(),
                'actual_minutes' => $actualMinutes,
                'notes' => $notes ?? $task->notes,
            ]);

            // Drive the room to VACANT_CLEAN via the existing
            // MarkHousekeepingDoneAction. This preserves LWW conflict
            // resolution and the audit trail.
            $this->markDone->execute(new \App\Domain\Room\Actions\Inputs\MarkHousekeepingDoneInput(
                room_id: $task->room_id,
                actor_id: $actorId,
                terminal_id: null,
                actual_minutes: $actualMinutes,
                notes: $notes ?? "Task #" . substr($task->id, 0, 8) . " closed.",
                lamport_seq: null,
            ));

            $this->emit(new HousekeepingTaskCompleted(
                task: $task->fresh(),
                actorId: $actorId,
            ));

            return $task->fresh();
        });
    }
}
