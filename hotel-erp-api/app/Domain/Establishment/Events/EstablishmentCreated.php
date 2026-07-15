<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Emitted when a new establishment is created and activated.
 *
 * Listeners (typical, all queued):
 *   - Notify the group admin
 *   - Update the BI consolidation
 *   - Audit log entry (handled by the AuditTrailObserver on the model)
 *   - Invalidate the group cache
 */
final class EstablishmentCreated extends DomainEvent
{
    use InteractsWithSockets;

    public function __construct(
        public readonly Establishment $establishment,
        public readonly string $actorId,
    ) {
        parent::__construct($establishment->id);
    }

    /**
     * The channels the event broadcasts on. The establishment dashboard
     * subscribes to its own group channel to update in real-time.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('group.' . $this->establishment->group_id),
            new PrivateChannel('establishment.' . $this->establishment->id),
        ];
    }
}
