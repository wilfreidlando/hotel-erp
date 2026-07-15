<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions;

use App\Domain\Integration\Models\IncidentSeverity;
use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationIncident;
use App\Domain\Support\BaseAction;

/**
 * Logs an integration incident.
 *
 * Flow:
 *   - Create an IntegrationIncident row with severity, event_type, message.
 *   - Optionally mark the parent Integration as FAILED.
 *   - Return the incident record.
 */
final class LogIncidentAction extends BaseAction
{
    public function execute(
        Integration $integration,
        IncidentSeverity $severity,
        string $eventType,
        string $message,
        ?int $httpCode = null,
        ?string $providerCode = null,
        ?array $context = null,
    ): IntegrationIncident {
        return $this->transaction(function () use (
            $integration, $severity, $eventType, $message, $httpCode, $providerCode, $context
        ) {
            $incident = IntegrationIncident::create([
                'integration_id' => $integration->id,
                'establishment_id' => $integration->establishment_id,
                'severity' => $severity,
                'event_type' => $eventType,
                'message' => $message,
                'http_code' => $httpCode,
                'provider_code' => $providerCode,
                'context' => $context,
                'occurred_at' => now(),
            ]);

            // Escalate integration to FAILED on CRITICAL or ERROR
            if (in_array($severity, [IncidentSeverity::ERROR, IncidentSeverity::CRITICAL], true)) {
                $integration->markFailed();
            }

            return $incident;
        });
    }
}
