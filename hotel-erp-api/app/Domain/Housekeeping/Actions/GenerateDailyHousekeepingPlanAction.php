<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingDailyPlanGenerated;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Housekeeping\Models\HousekeepingTaskType;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Vol.1 §Module 15 — Auto-generate the daily housekeeping plan.
 *
 * CDC M15 parcours 1 step 1: "Le planning quotidien est généré
 * automatiquement selon les départs et arrivées prévus."
 *
 * V1 scope (Sprint 4.5): for each room whose last reservation checked
 * out today AND that does not already have a non-terminal task for
 * today, create a STANDARD_CLEAN PENDING task. Future sprints will
 * extend this to consider arrivals, agent availability, deep-clean
 * cadence, etc.
 *
 * No-ops gracefully when there's nothing to plan (returns an empty
 * collection + still emits the event for the audit trail).
 */
final class GenerateDailyHousekeepingPlanAction extends BaseAction
{
    public function execute(string $establishmentId, ?Carbon $date = null): Collection
    {
        $date ??= Carbon::today();

        $checkedOutRoomIds = Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->whereDate('checked_out_at', $date)
            ->pluck('room_id')
            ->unique();

        if ($checkedOutRoomIds->isEmpty()) {
            $this->emit(new HousekeepingDailyPlanGenerated(
                establishmentId: $establishmentId,
                date: $date,
                tasks: collect(),
            ));
            return collect();
        }

        // Skip rooms that already have an active task today.
        $alreadyPlannedRoomIds = HousekeepingTask::query()
            ->where('establishment_id', $establishmentId)
            ->whereDate('scheduled_date', $date)
            ->whereIn('status', [
                HousekeepingTaskStatus::PENDING->value,
                HousekeepingTaskStatus::IN_PROGRESS->value,
                HousekeepingTaskStatus::COMPLETED->value,
            ])
            ->pluck('room_id')
            ->unique();

        $roomIds = $checkedOutRoomIds->diff($alreadyPlannedRoomIds);

        $tasks = collect();
        foreach ($roomIds as $roomId) {
            $room = Room::find($roomId);
            if ($room === null) {
                continue;
            }
            $task = HousekeepingTask::create([
                'room_id' => $roomId,
                'establishment_id' => $establishmentId,
                'status' => HousekeepingTaskStatus::PENDING->value,
                'type' => HousekeepingTaskType::TURNOVER_CLEAN->value,
                'priority' => 'NORMAL',
                'scheduled_date' => $date->toDateString(),
            ]);
            $tasks->push($task->fresh());
        }

        $this->emit(new HousekeepingDailyPlanGenerated(
            establishmentId: $establishmentId,
            date: $date,
            tasks: $tasks,
        ));

        return $tasks;
    }
}
