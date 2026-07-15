<?php

declare(strict_types=1);

namespace App\Domain\Integration\Events;

use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationHealthCheck;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a health check on a third-party integration fails.
 * Listeners (typical):
 *   - Notify the establishment admin
 *   - If the failure crosses the threshold, suggest enabling
 *     "degraded mode" (Vol.1 Règle de gestion)
 */
final class IntegrationHealthCheckFailed extends DomainEvent
{
    public function __construct(
        public readonly Integration $integration,
        public readonly IntegrationHealthCheck $check,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
