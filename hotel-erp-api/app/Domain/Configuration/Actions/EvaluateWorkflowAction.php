<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Collection;

final class EvaluateWorkflowAction extends BaseAction
{
    /**
     * Evaluate conditions against a context and return the matching first step.
     *
     * @param array<string, mixed> $context e.g. ['amount' => 5000, 'type' => 'refund']
     */
    public function execute(WorkflowDefinition $workflow, array $context): ?WorkflowStep
    {
        if (! $workflow->isActive()) {
            return null;
        }

        // Check if workflow-level conditions are met
        if (! $this->evaluateConditions($workflow->conditions ?? [], $context)) {
            return null;
        }

        // Return the first active step ordered by priority
        return $workflow->steps()
            ->where('status', WorkflowStep::STATUS_ACTIVE)
            ->orderBy('step_order')
            ->get()
            ->first(fn (WorkflowStep $step) => $this->evaluateConditions($step->conditions ?? [], $context));
    }

    /**
     * Evaluate all conditions against a context.
     *
     * @param array<array{field: string, operator: string, value: mixed}> $conditions
     * @param array<string, mixed> $context
     */
    private function evaluateConditions(array $conditions, array $context): bool
    {
        if (empty($conditions)) {
            return true;
        }

        foreach ($conditions as $condition) {
            $field = $condition['field'] ?? null;
            $operator = $condition['operator'] ?? 'eq';
            $value = $condition['value'] ?? null;
            $contextValue = $context[$field] ?? null;

            if (! $this->evaluateOperator($operator, $contextValue, $value)) {
                return false;
            }
        }

        return true;
    }

    private function evaluateOperator(string $operator, mixed $contextValue, mixed $conditionValue): bool
    {
        return match ($operator) {
            'eq' => $contextValue === $conditionValue,
            'neq' => $contextValue !== $conditionValue,
            'gt' => (is_numeric($contextValue) && is_numeric($conditionValue)) && $contextValue > $conditionValue,
            'gte' => (is_numeric($contextValue) && is_numeric($conditionValue)) && $contextValue >= $conditionValue,
            'lt' => (is_numeric($contextValue) && is_numeric($conditionValue)) && $contextValue < $conditionValue,
            'lte' => (is_numeric($contextValue) && is_numeric($conditionValue)) && $contextValue <= $conditionValue,
            'in' => is_array($conditionValue) && in_array($contextValue, $conditionValue, true),
            'not_in' => is_array($conditionValue) && ! in_array($contextValue, $conditionValue, true),
            'contains' => is_string($contextValue) && str_contains($contextValue, (string) $conditionValue),
            'exists' => array_key_exists($operator, $contextValue) || $contextValue !== null,
            default => true,
        };
    }
}
