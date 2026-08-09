<?php

declare(strict_types=1);

namespace App\Http\Resources\Integration;

use App\Http\Resources\ApiResource;

use App\Domain\Integration\Models\Integration;
use App\Support\Integration\IntegrationDispatcher;

/**
 * Returns integration details with masked credentials (never plain text).
 *
 * The dispatcher is resolved lazily to avoid a hard service dependency
 * in the resource constructor.
 */
final class IntegrationDetailResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Integration $this */
        $dispatcher = app(IntegrationDispatcher::class);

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
            'config' => $this->when(
                $this->config !== null,
                fn () => [
                    'masked_credentials' => $this->config->maskedCredentials(),
                    'options' => $this->config->options,
                    'masked_meta' => $dispatcher->maskedConfig($this),
                ]
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
