<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingTaskReworkRequested;
use App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Vol.1 §Module 15 — Reject an inspection (COMPLETED → IN_PROGRESS).
 *
 * CDC M15 parcours 1 step 5: the gouvernante inspects the room
 * and signals an anomaly to be redone. We:
 *   - Re-open the task (status → IN_PROGRESS, completed_at cleared,
 *     inspected_at set with the rejection reason).
 *   - Bump `rework_count` (KPI).
 *   - Reset the room to `vacant_dirty` so the next `Complete` call
 *     can drive it back to `vacant_clean` via `MarkHousekeepingDone`.
 *
 * Emits {@see HousekeepingTaskReworkRequested}.
 */
final class RejectHousekeepingInspectionAction extends BaseAction
{
    public function execute(
        HousekeepingTask $task,
        string $actorId,
        string $reason,
    ): HousekeepingTask {
        return $this->transaction(function () use ($task, $actorId, $reason): HousekeepingTask {
            if (! $task->statusEnum()->canTransitionTo(HousekeepingTaskStatus::IN_PROGRESS)) {
                throw new InvalidHousekeepingTransitionException(
                    "Cannot rework task in status '{$task->status}'."
                );
            }

            $task->update([
                'status' => HousekeepingTaskStatus::IN_PROGRESS->value,
                'started_at' => Carbon::now(),
                'completed_at' => null,
                'inspected_at' => Carbon::now(),
                'inspection_notes' => $reason,
                'rework_count' => (int) $task->rework_count + 1,
            ]);

            // Reset the room to vacant_dirty so the next clean
            // cycle re-validates the work end-to-end.
            $room = Room::find($task->room_id);
            if ($room !== null && $room->status === RoomStatus::VACANT_CLEAN) {
                $room->update([
                    'status' => RoomStatus::VACANT_DIRTY->value,
                ]);
            }

            $this->emit(new HousekeepingTaskReworkRequested(
                task: $task->fresh(),
                actorId: $actorId,
                reason: $reason,
            ));

            return $task->fresh();
        });
    }
}
