<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Events;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a housekeeping task was planned for a room and
 * scheduled to an agent. The room's `vacant_dirty` status is
 * unchanged at this point — the agent will mark IN_PROGRESS when
 * they actually start.
 */
final class HousekeepingTaskCreated extends DomainEvent
{
    public function __construct(
        public readonly HousekeepingTask $task,
        public readonly string $actorId,
    ) {
        parent::__construct($task->establishment_id);
    }
}
