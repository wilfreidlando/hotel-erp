<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Events;

use App\Domain\Support\DomainEvent;

/**
 * Emitted when any configuration entity is changed.
 * Generic catch-all event for cache invalidation and audit.
 *
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T13:
 *   Properly chains parent::__construct with establishmentId.
 *   Previously the constructor omitted the required establishmentId
 *   argument, so every emit() would throw ArgumentCountError.
 */
final class ConfigurationChanged extends DomainEvent
{
    public function __construct(
        public readonly string $entityType,
        public readonly string $entityId,
        public readonly string $action,
        public readonly string $actorId,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}