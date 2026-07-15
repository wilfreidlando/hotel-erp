<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

/**
 * Severity level of an integration incident.
 */
enum IncidentSeverity: string
{
    case WARNING = 'warning';    // non-fatal, retry succeeded
    case ERROR = 'error';        // request failed, may be recoverable
    case CRITICAL = 'critical';  // persistent failure, manual action needed
}
