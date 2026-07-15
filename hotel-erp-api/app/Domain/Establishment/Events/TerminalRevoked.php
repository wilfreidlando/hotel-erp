<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Emitted when a terminal is revoked. The PowerSync bucket is dropped
 * for the device, the Sanctum token is invalidated, and any cached
 * offline data on the device is no longer trusted.
 */
final class TerminalRevoked extends DomainEvent
{
    use InteractsWithSockets;

    public function __construct(
        public readonly Establishment $establishment,
        public readonly string $terminalId,
        public readonly string $reason,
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
