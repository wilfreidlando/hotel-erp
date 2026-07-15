<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Events;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a workflow definition is created and activated.
 */
final class WorkflowCreated extends DomainEvent
{
    public function __construct(
        public readonly WorkflowDefinition $workflow,
        public readonly string $actorId,
    ) {
        parent::__construct($workflow->establishment_id);
    }
}
