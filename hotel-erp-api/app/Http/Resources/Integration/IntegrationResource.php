<?php

declare(strict_types=1);

namespace App\Http\Resources\Integration;

use App\Http\Resources\ApiResource;

use App\Domain\Integration\Models\Integration;

/**
 * @mixin Integration
 */
final class IntegrationResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Integration $this */
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'type_category' => $this->type->category(),
            'status' => $this->status->value,
            'name' => $this->name,
            'description' => $this->description,
            'endpoint_url' => $this->endpoint_url,
            'metadata' => $this->metadata,
            'last_tested_at' => $this->last_tested_at?->toIso8601String(),
            'has_config' => $this->hasConfig(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
