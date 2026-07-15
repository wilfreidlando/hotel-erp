<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\WorkflowTransition;
use App\Http\Resources\ApiResource;

/**
 * @mixin WorkflowTransition
 */
final class WorkflowTransitionResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var WorkflowTransition $this */
        return [
            'id' => $this->id,
            'workflow_definition_id' => $this->workflow_definition_id,
            'from_step_id' => $this->from_step_id,
            'to_step_id' => $this->to_step_id,
            'event' => $this->event,
            'transition_type' => $this->transition_type,
            'conditions' => $this->conditions,
            'label' => $this->label,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
