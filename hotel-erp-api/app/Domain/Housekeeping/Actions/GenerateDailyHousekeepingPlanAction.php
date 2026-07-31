<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions;

use App\Domain\Housekeeping\Events\HousekeepingDailyPlanGenerated;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Housekeeping\Models\HousekeepingTaskType;
use App\Domain\Reservation\Models\ReservationLine;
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
 * HOTFIX-CHECKLIST.md#c7 (Sprint A1.2 deferred) — the original
 * implementation read `Reservation::checked_out_at` (a column that
 * does not exist — was added later in Sprint B1 / check-out flow).
 * Per the user's decision, we instead use `ReservationLine::check_out_date`
 * which is the actual stored departure date per line. This is the
 * authoritative "guest leaves today" signal — see also the CHECKED_OUT
 * status check below (a cancelled reservation has lines with
 * `status='CANCELLED'` or never existed).
 *
 * No-ops gracefully when there's nothing to plan (returns an empty
 * collection + still emits the event for the audit trail).
 */
final class GenerateDailyHousekeepingPlanAction extends BaseAction
{
    public function execute(string $establishmentId, ?Carbon $date = null): Collection
    {
        $date ??= Carbon::today();

        // A "checked-out today" room is identified by a reservation_line
        // whose `check_out_date` = $date AND whose parent reservation is
        // NOT cancelled/no-show (we filter status='CANCELLED' lines out
        // by joining the parent reservation). The `room_id IS NOT NULL`
        // filter excludes pre-assigned-only lines (the guest hasn't
        // arrived yet, so no actual departure happened).
        $checkedOutRoomIds = ReservationLine::query()
            ->where('reservation_lines.establishment_id', $establishmentId)
            ->whereDate('reservation_lines.check_out_date', $date)
            ->whereNotNull('reservation_lines.room_id')
            ->whereNotIn('reservation_lines.status', ['CANCELLED', 'NO_SHOW'])
            ->join('reservations', 'reservation_lines.reservation_id', '=', 'reservations.id')
            ->whereNotIn('reservations.status', ['CANCELLED', 'NO_SHOW', 'DRAFT'])
            ->pluck('reservation_lines.room_id')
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
