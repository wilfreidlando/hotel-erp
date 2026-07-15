<?php

declare(strict_types=1);

namespace App\Domain\Integration\Events;

use App\Domain\Integration\Models\Integration;
use App\Domain\Support\DomainEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Emitted when an integration is deactivated (manually or by system).
 *
 * Listeners (typical, all queued):
 *   - Alert the establishment admin
 *   - Cancel any scheduled sync jobs
 *   - Invalidate caches
 */
final class IntegrationDeactivated extends DomainEvent
{
    use InteractsWithSockets;

    public function __construct(
        public readonly Integration $integration,
        public readonly string $reason,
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
