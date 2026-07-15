<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\WorkflowStep;
use App\Http\Resources\ApiResource;

/**
 * @mixin WorkflowStep
 */
final class WorkflowStepResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var WorkflowStep $this */
        return [
            'id' => $this->id,
            'workflow_definition_id' => $this->workflow_definition_id,
            'name' => $this->name,
            'step_order' => $this->step_order,
            'step_type' => $this->step_type,
            'approver_type' => $this->approver_type,
            'approver_id' => $this->approver_id,
            'approver_department_id' => $this->approver_department_id,
            'step_config' => $this->step_config,
            'conditions' => $this->conditions,
            'timeout_hours' => $this->timeout_hours,
            'escalate_to' => $this->escalate_to,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
