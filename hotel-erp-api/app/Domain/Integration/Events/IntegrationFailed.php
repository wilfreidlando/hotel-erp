<?php

declare(strict_types=1);

namespace App\Domain\Integration\Events;

use App\Domain\Integration\Models\Integration;
use App\Domain\Support\DomainEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Emitted when a connection test fails.
 *
 * Listeners (typical, all queued):
 *   - Alert the establishment admin
 *   - Open an incident ticket
 *   - Mark the integration as failed
 */
final class IntegrationFailed extends DomainEvent
{
    use InteractsWithSockets;

    public function __construct(
        public readonly Integration $integration,
        public readonly string $errorMessage,
        public readonly ?int $httpCode = null,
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
