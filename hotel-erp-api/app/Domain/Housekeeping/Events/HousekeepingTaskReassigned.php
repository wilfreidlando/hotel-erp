<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Events;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a task was re-assigned from one agent to another.
 */
final class HousekeepingTaskReassigned extends DomainEvent
{
    public function __construct(
        public readonly HousekeepingTask $task,
        public readonly string $actorId,
        public readonly ?string $previousAssigneeId,
    ) {
        parent::__construct($task->establishment_id);
    }
}
