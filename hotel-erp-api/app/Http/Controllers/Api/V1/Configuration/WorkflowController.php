<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateWorkflowAction;
use App\Domain\Configuration\Actions\DeleteWorkflowAction;
use App\Domain\Configuration\Actions\EvaluateWorkflowAction;
use App\Domain\Configuration\Actions\Inputs\CreateWorkflowInput;
use App\Domain\Configuration\Actions\UpdateWorkflowAction;
use App\Domain\Configuration\Actions\Inputs\UpdateWorkflowInput;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Http\Resources\Configuration\WorkflowDefinitionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
 */
final class WorkflowController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = WorkflowDefinition::query()
            ->when($request->query('entity_type'), fn ($q, $t) => $q->where('entity_type', $t))
            ->when($request->query('trigger_event'), fn ($q, $e) => $q->where('trigger_event', $e))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return WorkflowDefinitionResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new WorkflowDefinitionResource(
            WorkflowDefinition::with('steps')->findOrFail($id)
        ))->response();
    }

    public function store(Request $request, CreateWorkflowAction $action): JsonResponse
    {
        Gate::authorize('createWorkflow', [WorkflowDefinition::class, $request->header('X-Establishment-Id')]);

        $input = CreateWorkflowInput::from($request->merge([
            'establishment_id' => $request->header('X-Establishment-Id'),
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new WorkflowDefinitionResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateWorkflowAction $action): JsonResponse
    {
        $workflow = WorkflowDefinition::findOrFail($id);
        Gate::authorize('updateWorkflow', $workflow);

        $input = UpdateWorkflowInput::from($request->merge([
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new WorkflowDefinitionResource($action->execute($workflow, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteWorkflowAction $action): JsonResponse
    {
        $workflow = WorkflowDefinition::findOrFail($id);
        Gate::authorize('deleteWorkflow', $workflow);

        $action->execute($workflow);

        return response()->json(null, 204);
    }

    /**
     * Chantier 30 — seul point d'écriture sur une étape. Le catalogue
     * de workflows est fermé (pas de création/suppression d'étape,
     * voir `DefaultWorkflowSeeder`) : seuls le rôle approbateur et
     * l'état actif/inactif d'une étape déjà seedée sont réglables.
     */
    public function updateStep(Request $request, string $id, string $stepId): JsonResponse
    {
        $workflow = WorkflowDefinition::findOrFail($id);
        Gate::authorize('updateWorkflow', $workflow);

        $step = $workflow->steps()->where('id', $stepId)->firstOrFail();

        $data = $request->validate([
            'approver_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'status' => ['sometimes', 'string', 'in:'.WorkflowStep::STATUS_ACTIVE.','.WorkflowStep::STATUS_INACTIVE],
        ]);

        $step->update($data);

        return response()->json(['data' => [
            'id' => $step->id,
            'name' => $step->name,
            'step_order' => $step->step_order,
            'approver_type' => $step->approver_type,
            'approver_id' => $step->approver_id,
            'status' => $step->status,
        ]]);
    }

    public function evaluate(Request $request, string $id, EvaluateWorkflowAction $action): JsonResponse
    {
        $workflow = WorkflowDefinition::findOrFail($id);
        Gate::authorize('viewAnyWorkflow', [WorkflowDefinition::class, $workflow->establishment_id]);

        $step = $action->execute($workflow, $request->input('context', []));

        return response()->json([
            'data' => [
                'workflow_id' => $workflow->id,
                'triggered' => $step !== null,
                'step' => $step ? [
                    'id' => $step->id,
                    'name' => $step->name,
                    'step_order' => $step->step_order,
                    'step_type' => $step->step_type,
                    'approver_type' => $step->approver_type,
                    'approver_id' => $step->approver_id,
                    'timeout_hours' => $step->timeout_hours,
                ] : null,
            ],
        ]);
    }
}
