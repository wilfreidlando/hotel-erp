<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Actions\Inputs\CreateHousekeepingTaskInput;
use App\Domain\Housekeeping\Events\HousekeepingTaskCreated;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Housekeeping\Models\HousekeepingTaskType;
use App\Domain\Support\BaseAction;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;

/**
 * Vol.1 §Module 15 — Plan a housekeeping task.
 *
 * Creates a row in `housekeeping_tasks`. The room's `Room.status` is
 * **not** mutated here — the room already reflects its current state
 * (typically `vacant_dirty` after a check-out). The action will
 * later chain into `MarkHousekeepingDoneAction` via the task's
 * COMPLETED transition (the room moves back to `vacant_clean`).
 *
 * Emits {@see HousekeepingTaskCreated}.
 */
final class CreateHousekeepingTaskAction extends BaseAction
{
    public function execute(CreateHousekeepingTaskInput $input): HousekeepingTask
    {
        return $this->transaction(function () use ($input): HousekeepingTask {
            $room = Room::findOrFail($input->room_id);

            $task = HousekeepingTask::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'assigned_to_user_id' => $input->assigned_to_user_id,
                'assigned_by_user_id' => $input->actor_id,
                'status' => HousekeepingTaskStatus::PENDING->value,
                'type' => HousekeepingTaskType::tryFrom($input->type)?->value
                    ?? HousekeepingTaskType::STANDARD_CLEAN->value,
                'priority' => $input->priority,
                'scheduled_date' => $input->scheduled_date,
                'scheduled_window_start' => $input->scheduled_window_start,
                'scheduled_window_end' => $input->scheduled_window_end,
                'notes' => $input->notes,
            ]);

            $this->emit(new HousekeepingTaskCreated(
                task: $task->fresh(),
                actorId: $input->actor_id,
            ));

            return $task->fresh();
        });
    }
}
