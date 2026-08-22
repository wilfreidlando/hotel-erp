<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Housekeeping;

use App\Domain\Housekeeping\Actions\CancelHousekeepingTaskAction;
use App\Domain\Housekeeping\Actions\CompleteHousekeepingTaskAction;
use App\Domain\Housekeeping\Actions\CreateHousekeepingTaskAction;
use App\Domain\Housekeeping\Actions\GenerateDailyHousekeepingPlanAction;
use App\Domain\Housekeeping\Actions\Inputs\CreateHousekeepingTaskInput;
use App\Domain\Housekeeping\Actions\InspectHousekeepingTaskAction;
use App\Domain\Housekeeping\Actions\ReassignHousekeepingTaskAction;
use App\Domain\Housekeeping\Actions\RejectHousekeepingInspectionAction;
use App\Domain\Housekeeping\Actions\SignalMaintenanceAnomalyAction;
use App\Domain\Housekeeping\Actions\StartHousekeepingTaskAction;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Housekeeping\CreateHousekeepingTaskRequest;
use App\Http\Resources\Housekeeping\HousekeepingTaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vol.1 §Module 15 — Housekeeping task API.
 *
 * Routes:
 *   - GET    /housekeeping-tasks                 list (filtered, paginated)
 *   - POST   /housekeeping-tasks                 plan a task
 *   - GET    /housekeeping-tasks/{id}            show
 *   - POST   /housekeeping-tasks/{id}/start      PENDING → IN_PROGRESS
 *   - POST   /housekeeping-tasks/{id}/complete   IN_PROGRESS → COMPLETED
 *   - POST   /housekeeping-tasks/{id}/inspect    COMPLETED → INSPECTED
 *   - POST   /housekeeping-tasks/{id}/cancel     * → CANCELLED
 *   - PATCH  /housekeeping-tasks/{id}            update notes / assign
 *   - DELETE /housekeeping-tasks/{id}            soft delete (rarely used)
 *
 * State machine: see {@see \App\Domain\Housekeeping\Models\HousekeepingTaskStatus::canTransitionTo()}.
 */
final class HousekeepingTaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = HousekeepingTask::query()
            ->when(
                $request->query('status'),
                fn ($q, $s) => $q->where('status', $s),
            )
            ->when(
                $request->query('assigned_to_user_id'),
                fn ($q, $id) => $q->where('assigned_to_user_id', $id),
            )
            ->when(
                $request->query('room_id'),
                fn ($q, $id) => $q->where('room_id', $id),
            )
            ->when(
                $request->query('scheduled_date'),
                fn ($q, $d) => $q->whereDate('scheduled_date', $d),
            )
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_window_start');

        $perPage = (int) $request->query('per_page', '50');
        $perPage = max(1, min($perPage, 200));

        $tasks = $query->cursorPaginate($perPage);

        return HousekeepingTaskResource::collection($tasks)->response();
    }

    public function show(string $id): JsonResponse
    {
        $task = HousekeepingTask::findOrFail($id);

        return (new HousekeepingTaskResource($task))->response();
    }

    public function store(
        CreateHousekeepingTaskRequest $request,
        CreateHousekeepingTaskAction $action,
    ): JsonResponse {
        $input = CreateHousekeepingTaskInput::fromRequest($request);
        $task = $action->execute($input);

        return (new HousekeepingTaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function start(
        string $id,
        Request $request,
        StartHousekeepingTaskAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $updated = $action->execute($task, $actorId);

        return (new HousekeepingTaskResource($updated))->response();
    }

    public function complete(
        string $id,
        Request $request,
        CompleteHousekeepingTaskAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $actualMinutes = (int) $request->input('actual_minutes', 0);
        $notes = $request->input('notes');
        $productsUsed = $request->input('products_used');
        $updated = $action->execute(
            $task,
            $actorId,
            $actualMinutes,
            is_string($notes) ? $notes : null,
            is_array($productsUsed) ? $productsUsed : null,
        );

        return (new HousekeepingTaskResource($updated))->response();
    }

    public function inspect(
        string $id,
        Request $request,
        InspectHousekeepingTaskAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $notes = $request->input('inspection_notes');
        $updated = $action->execute(
            $task,
            $actorId,
            is_string($notes) ? $notes : null,
        );

        return (new HousekeepingTaskResource($updated))->response();
    }

    public function cancel(
        string $id,
        Request $request,
        CancelHousekeepingTaskAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $reason = $request->input('reason');
        $updated = $action->execute(
            $task,
            $actorId,
            is_string($reason) ? $reason : null,
        );

        return (new HousekeepingTaskResource($updated))->response();
    }

    /**
     * POST /api/v1/housekeeping-tasks/{id}/reject
     * Gouvernante signals an anomaly → task re-opens
     * (COMPLETED → IN_PROGRESS) with `rework_count++` and the
     * room is reset to `vacant_dirty`.
     */
    public function reject(
        string $id,
        Request $request,
        RejectHousekeepingInspectionAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $reason = (string) $request->input('reason', '');
        if (trim($reason) === '') {
            return response()->json(
                ['error' => 'reason_required', 'message' => 'Une raison est obligatoire pour rejeter l\'inspection.'],
                422,
            );
        }
        $updated = $action->execute($task, $actorId, $reason);

        return (new HousekeepingTaskResource($updated))->response();
    }

    /**
     * POST /api/v1/housekeeping-tasks/{id}/reassign
     * Move the task to a different agent.
     */
    public function reassign(
        string $id,
        Request $request,
        ReassignHousekeepingTaskAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $newAssigneeId = $request->input('assigned_to_user_id');
        $updated = $action->execute(
            $task,
            $actorId,
            is_string($newAssigneeId) ? $newAssigneeId : null,
        );

        return (new HousekeepingTaskResource($updated))->response();
    }

    /**
     * POST /api/v1/housekeeping-tasks/{id}/signal-anomaly
     * Agent flags an issue found during cleaning → creates a Module 16
     * maintenance ticket and links it on the task.
     */
    public function signalAnomaly(
        string $id,
        Request $request,
        SignalMaintenanceAnomalyAction $action,
    ): JsonResponse {
        $task = HousekeepingTask::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $title = (string) $request->input('title', '');
        $description = (string) $request->input('description', '');
        if (trim($title) === '' || trim($description) === '') {
            return response()->json(
                ['error' => 'title_and_description_required'],
                422,
            );
        }
        $updated = $action->execute($task, $actorId, $title, $description);

        return (new HousekeepingTaskResource($updated))->response();
    }

    /**
     * POST /api/v1/housekeeping-tasks/generate-daily
     * Walks today's checkouts and creates one PENDING STANDARD_CLEAN
     * task per room not already planned. Idempotent (re-running for
     * the same day is a no-op for already-planned rooms).
     */
    public function generateDaily(
        Request $request,
        GenerateDailyHousekeepingPlanAction $action,
    ): JsonResponse {
        $establishmentId = (string) $request->header('X-Establishment-Id');
        if ($establishmentId === '') {
            abort(403, 'No establishment bound to the current request.');
        }
        $dateInput = $request->input('date');
        $date = is_string($dateInput) && $dateInput !== ''
            ? \Illuminate\Support\Carbon::parse($dateInput)
            : null;

        $tasks = $action->execute($establishmentId, $date);

        return \App\Http\Resources\Housekeeping\HousekeepingTaskResource::collection($tasks)
            ->response()
            ->setStatusCode(201);
    }
}
