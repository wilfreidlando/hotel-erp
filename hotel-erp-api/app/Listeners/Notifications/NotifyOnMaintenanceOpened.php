<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Maintenance\Events\MaintenanceTicketOpened;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sprint C1 — notify the maintenance team when a ticket is opened.
 * Manager CCs in case the issue is blocking (we route via the
 * `summary` field).
 */
final class NotifyOnMaintenanceOpened implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(MaintenanceTicketOpened $event): void
    {
        $this->dispatcher->dispatch(
            template: \App\Domain\Notification\Enums\NotificationType::MAINTENANCE_OPENED,
            establishmentId: $event->ticket->establishment_id,
            payload: [
                'user_ids' => $this->resolveMaintenanceUserIds($event->ticket->establishment_id),
                'summary' => sprintf(
                    '[%s] %s — %s',
                    strtoupper($event->ticket->priority),
                    $event->ticket->title,
                    $event->ticket->room_id ?? 'no-room',
                ),
                'ticket_id' => $event->ticket->id,
                'priority' => $event->ticket->priority,
            ],
            route: '/maintenance/' . $event->ticket->id,
            severity: $event->ticket->priority === 'CRITICAL' ? 'critical' : 'warning',
        );
    }

    /**
     * @return array<int, string>
     */
    private function resolveMaintenanceUserIds(string $establishmentId): array
    {
        // For Sprint C1 the recipient set is every active user on the
        // establishment. The real role routing is added in Sprint D+.
        return \App\Domain\Identity\Models\User::query()
            ->whereHas('establishments', function ($q) use ($establishmentId) {
                $q->where('establishment_id', $establishmentId)->where('active', true);
            })
            ->pluck('id')
            ->all();
    }
}