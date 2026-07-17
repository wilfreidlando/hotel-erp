<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Events;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: the gouvernante inspected the work and approved it
 * (`COMPLETED → INSPECTED`). The room's status was already
 * `vacant_clean` from the prior `MarkHousekeepingDoneAction`; this
 * event closes the housekeeping-task lifecycle.
 */
final class HousekeepingTaskInspected extends DomainEvent
{
    public function __construct(
        public readonly HousekeepingTask $task,
        public readonly string $actorId,
    ) {
        parent::__construct($task->establishment_id);
    }
}
