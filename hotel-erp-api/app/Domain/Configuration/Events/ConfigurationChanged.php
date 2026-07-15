<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Events;

use App\Domain\Support\DomainEvent;

/**
 * Emitted when any configuration entity is changed.
 * Generic catch-all event for cache invalidation and audit.
 */
final class ConfigurationChanged extends DomainEvent
{
    public function __construct(
        public readonly string $entityType,
        public readonly string $entityId,
        public readonly string $action,
        public readonly string $actorId,
    ) {
    }
}
