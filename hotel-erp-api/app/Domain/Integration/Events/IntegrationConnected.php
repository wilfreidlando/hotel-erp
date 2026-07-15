<?php

declare(strict_types=1);

namespace App\Domain\Integration\Events;

use App\Domain\Integration\Models\Integration;
use App\Domain\Support\DomainEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Emitted when an integration transitions to the active state.
 *
 * Listeners (typical, all queued):
 *   - Invalidate relevant caches
 *   - Notify establishment admin
 *   - Trigger first-sync job
 */
final class IntegrationConnected extends DomainEvent
{
    use InteractsWithSockets;

    public function __construct(
        public readonly Integration $integration,
    ) {
        parent::__construct($integration->establishment_id);
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('establishment.' . $this->integration->establishment_id),
        ];
    }
}
