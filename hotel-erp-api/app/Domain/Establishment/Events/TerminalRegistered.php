<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Emitted when a terminal is enrolled. Listeners invalidate caches
 * and notify the group admin.
 */
final class TerminalRegistered extends DomainEvent
{
    use InteractsWithSockets;

    public function __construct(
        public readonly Establishment $establishment,
        public readonly string $terminalId,
        public readonly string $actorId,
    ) {
        parent::__construct($establishment->id);
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('establishment.' . $this->establishment->id),
        ];
    }
}
