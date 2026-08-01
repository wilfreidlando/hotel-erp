<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Events;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a workflow definition is updated.
 *
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T2:
 *   Previously, UpdateWorkflowAction emitted WorkflowCreated (bug),
 *   causing any listener of the create event to fire spuriously on
 *   every patch. Use this event for "workflow changed" semantics
 *   (cache invalidation, workflow engine reload, etc.).
 */
final class WorkflowUpdated extends DomainEvent
{
    public function __construct(
        public readonly WorkflowDefinition $workflow,
        public readonly string $actorId,
        /** @var array<string, mixed> */
        public readonly array $changedFields = [],
    ) {
        parent::__construct($workflow->establishment_id);
    }
}
