<?php

declare(strict_types=1);

namespace App\Listeners\Configuration;

use App\Domain\Configuration\Actions\ExecuteWorkflowAction;
use App\Domain\Configuration\Models\WorkflowDefinition;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Sprint M3 — Trigger workflows on domain events.
 *
 * Listens to Eloquent events (created, updated) and matches any active
 * WorkflowDefinition with the matching (entity_type, trigger_event).
 * For each match, dispatches an execution via {@see ExecuteWorkflowAction}.
 *
 * ADR-0014 §3.6 — domain events drive workflows. Example flow:
 *
 *   Reservation created
 *     → fires "created" event on Reservation::class
 *     → matches WorkflowDefinition(entity_type=Reservation, trigger=created)
 *     → ExecuteWorkflowAction runs with conditions (e.g. total_amount > 500)
 *     → if conditions met, creates WorkflowExecution + advances through steps
 *
 * Async via ShouldQueue so a workflow backlog doesn't block the
 * triggering action.
 */
final class TriggerWorkflowOnModelEvent implements ShouldQueue
{
    public string $queue = 'workflows';

    public function __construct(
        private readonly ExecuteWorkflowAction $executeWorkflow,
    ) {}

    /**
     * @param  string  $modelClass  e.g. Reservation::class
     * @param  string  $eventName   e.g. created, updated
     * @param  array<string, mixed>  $context  payload to evaluate conditions against
     */
    public function handle(string $modelClass, string $eventName, Model $model, array $context = []): void
    {
        // Find all active workflows for this entity_type + trigger_event
        // within the establishment (RLS scope).
        $workflows = WorkflowDefinition::query()
            ->where('status', WorkflowDefinition::STATUS_ACTIVE)
            ->where('entity_type', $modelClass)
            ->where('trigger_event', $eventName)
            ->where('establishment_id', $model->establishment_id ?? null)
            ->get();

        if ($workflows->isEmpty()) {
            return;
        }

        foreach ($workflows as $workflow) {
            try {
                $this->executeWorkflow->execute(
                    workflow: $workflow,
                    sourceEntityType: $modelClass,
                    sourceEntityId: (string) $model->getKey(),
                    triggerEvent: $eventName,
                    context: $context,
                );
            } catch (\Throwable $e) {
                Log::error('Workflow execution failed', [
                    'workflow_id' => $workflow->id,
                    'source' => "{$modelClass}:{$model->getKey()}",
                    'event' => $eventName,
                    'error' => $e->getMessage(),
                ]);
                report($e);
            }
        }
    }
}
