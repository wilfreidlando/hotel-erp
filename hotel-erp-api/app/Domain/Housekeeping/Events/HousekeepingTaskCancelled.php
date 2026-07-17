<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Events;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a task was cancelled before reaching INSPECTED.
 */
final class HousekeepingTaskCancelled extends DomainEvent
{
    public function __construct(
        public readonly HousekeepingTask $task,
        public readonly string $actorId,
        public readonly ?string $reason,
    ) {
        parent::__construct($task->establishment_id);
    }
}
