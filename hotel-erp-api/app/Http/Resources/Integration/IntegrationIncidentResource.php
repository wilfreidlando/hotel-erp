<?php

declare(strict_types=1);

namespace App\Http\Resources\Integration;

use App\Http\Resources\ApiResource;

use App\Domain\Integration\Models\IntegrationIncident;

/**
 * @mixin IntegrationIncident
 */
final class IntegrationIncidentResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var IntegrationIncident $this */
        return [
            'id' => $this->id,
            'integration_id' => $this->integration_id,
            'severity' => $this->severity->value,
            'event_type' => $this->event_type,
            'message' => $this->message,
            'http_code' => $this->http_code,
            'provider_code' => $this->provider_code,
            'context' => $this->context,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
