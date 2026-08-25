<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\Executions\WorkflowExecution;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Configuration\Models\WorkflowTransition;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use Illuminate\Support\Facades\Log;

/**
 * Sprint M3 — Workflow execution engine (Vol.1 §Module 6).
 *
 * Takes a trigger event + source entity + context, evaluates the matching
 * WorkflowDefinition, and persists a WorkflowExecution that walks the
 * steps. Idempotent on (definition_id, source_entity_id, trigger_event) —
 * re-firing the same trigger does NOT create a duplicate execution; it
 * resumes the existing one if still pending/running.
 *
 * Auto-completes if the first step has no required approver (i.e. the
 * workflow is just a notification). For approval workflows, the
 * execution stays PENDING until an operator acts through the
 * WorkflowStepController endpoints (Sprint spare).
 */
final class ExecuteWorkflowAction extends BaseAction
{
    public function __construct(
        private readonly EvaluateWorkflowAction $evaluator,
    ) {}

    /**
     * @param  array<string, mixed>  $context  key/value payload evaluated against conditions
     */
    public function execute(
        WorkflowDefinition $workflow,
        string $sourceEntityType,
        string $sourceEntityId,
        string $triggerEvent,
        array $context = [],
    ): ?WorkflowExecution {
        // Idempotency: look up an existing non-terminal execution first.
        $existing = WorkflowExecution::query()
            ->where('workflow_definition_id', $workflow->id)
            ->where('source_entity_type', $sourceEntityType)
            ->where('source_entity_id', $sourceEntityId)
            ->where('trigger_event', $triggerEvent)
            ->whereIn('status', [
                WorkflowExecution::STATUS_PENDING,
                WorkflowExecution::STATUS_RUNNING,
            ])
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->transaction(function () use ($workflow, $sourceEntityType, $sourceEntityId, $triggerEvent, $context): WorkflowExecution {
            $execution = WorkflowExecution::create([
                'workflow_definition_id' => $workflow->id,
                'establishment_id' => $workflow->establishment_id,
                'source_entity_type' => $sourceEntityType,
                'source_entity_id' => $sourceEntityId,
                'trigger_event' => $triggerEvent,
                'status' => WorkflowExecution::STATUS_PENDING,
                'context' => $context,
            ]);

            Log::info('Workflow execution created', [
                'execution_id' => $execution->id,
                'workflow_id' => $workflow->id,
                'source' => "{$sourceEntityType}:{$sourceEntityId}",
            ]);

            $firstStep = $this->evaluator->execute($workflow, $context);
            if ($firstStep === null) {
                // Conditions not met — terminate without doing anything.
                $execution->transitionTo(WorkflowExecution::STATUS_CANCELLED);
                return $execution;
            }

            $execution->transitionTo(WorkflowExecution::STATUS_RUNNING, $firstStep->id);

            // Auto-complete if the first step has no approver/action
            // (e.g. a notification or logging step). For approval steps
            // the execution waits for operator action.
            if ($firstStep->requiresApproval() === false) {
                $execution = $this->advanceFromStep($execution, $firstStep);
            }

            return $execution->fresh();
        });
    }

    /**
     * Walk forward from a completed step to the next transition.
     */
    private function advanceFromStep(WorkflowExecution $execution, WorkflowStep $step): WorkflowExecution
    {
        // Chantier 30 — trouvé en vérifiant réellement un circuit à
        // plusieurs étapes (jamais exercé jusqu'ici) : `WorkflowStep`
        // n'a pas de méthode `definition()`, la relation réelle
        // s'appelle `workflowDefinition()`. `advanceFromStep()` n'a
        // donc jamais pu faire avancer un circuit au-delà de sa
        // première étape.
        $nextTransition = $step->workflowDefinition->transitions()
            ->where('from_step_id', $step->id)
            ->orderBy('id')
            ->first();

        if ($nextTransition === null) {
            // No outgoing transition → end of workflow.
            $execution->transitionTo(
                WorkflowExecution::STATUS_COMPLETED,
                toStepId: null,
            );
            return $execution;
        }

        $nextStep = WorkflowStep::query()->find($nextTransition->to_step_id);
        if ($nextStep === null) {
            $execution->transitionTo(
                WorkflowExecution::STATUS_FAILED,
                toStepId: $step->id,
            );
            return $execution;
        }

        if ($nextStep->requiresApproval()) {
            // Wait for operator — stay RUNNING at this step.
            $execution->transitionTo(
                WorkflowExecution::STATUS_RUNNING,
                toStepId: $nextStep->id,
            );
            return $execution;
        }

        $execution->transitionTo(
            WorkflowExecution::STATUS_RUNNING,
            toStepId: $nextStep->id,
        );

        return $this->advanceFromStep($execution, $nextStep);
    }

    /**
     * Operator-facing approve/reject action.
     */
    public function approve(WorkflowExecution $execution, WorkflowStep $step, string $actorId, ?string $notes = null): WorkflowExecution
    {
        return $this->transaction(function () use ($execution, $step, $actorId, $notes): WorkflowExecution {
            \App\Domain\Configuration\Models\Executions\WorkflowStepLog::create([
                'workflow_execution_id' => $execution->id,
                'workflow_step_id' => $step->id,
                'establishment_id' => $execution->establishment_id,
                'from_status' => $execution->status,
                'to_status' => $execution->status,
                'event' => 'approved',
                'actor_id' => $actorId,
                'notes' => $notes,
                'occurred_at' => now(),
            ]);
            return $this->advanceFromStep($execution, $step);
        });
    }

    public function reject(WorkflowExecution $execution, WorkflowStep $step, string $actorId, string $reason): WorkflowExecution
    {
        return $this->transaction(function () use ($execution, $step, $actorId, $reason): WorkflowExecution {
            \App\Domain\Configuration\Models\Executions\WorkflowStepLog::create([
                'workflow_execution_id' => $execution->id,
                'workflow_step_id' => $step->id,
                'establishment_id' => $execution->establishment_id,
                'from_status' => $execution->status,
                'to_status' => WorkflowExecution::STATUS_FAILED,
                'event' => 'rejected',
                'actor_id' => $actorId,
                'notes' => $reason,
                'occurred_at' => now(),
            ]);
            $execution->transitionTo(WorkflowExecution::STATUS_FAILED);
            return $execution->fresh();
        });
    }
}
