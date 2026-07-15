<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Http\Resources\ApiResource;

/**
 * @mixin WorkflowDefinition
 */
final class WorkflowDefinitionResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var WorkflowDefinition $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'name' => $this->name,
            'code' => $this->code,
            'entity_type' => $this->entity_type,
            'trigger_event' => $this->trigger_event,
            'description' => $this->description,
            'status' => $this->status,
            'conditions' => $this->conditions,
            'settings' => $this->settings,
            'steps' => WorkflowStepResource::collection($this->whenLoaded('steps')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
