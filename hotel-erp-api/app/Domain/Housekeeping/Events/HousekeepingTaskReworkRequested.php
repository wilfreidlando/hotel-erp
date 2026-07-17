<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Events;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: the gouvernante rejected an inspection and the
 * task was re-opened (COMPLETED → IN_PROGRESS, with `rework_count++`).
 * The room is reset to `vacant_dirty` to force the agent back into
 * the clean cycle.
 */
final class HousekeepingTaskReworkRequested extends DomainEvent
{
    public function __construct(
        public readonly HousekeepingTask $task,
        public readonly string $actorId,
        public readonly string $reason,
    ) {
        parent::__construct($task->establishment_id);
    }
}
