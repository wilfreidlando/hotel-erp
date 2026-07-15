<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

/**
 * Lifecycle status of an integration instance.
 */
enum IntegrationStatus: string
{
    case PENDING = 'pending';        // registered, awaiting credentials
    case ACTIVE = 'active';           // credentials configured, ready
    case DISABLED = 'disabled';      // manually turned off
    case FAILED = 'failed';          // last connection test failed

    public function isUsable(): bool
    {
        return $this === self::ACTIVE;
    }
}
