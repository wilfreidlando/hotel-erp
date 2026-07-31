<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Reservation\Events\GuestCheckedIn;
use App\Domain\Reservation\Events\StayExtended;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sprint C1 — notify housekeeping when a guest is in-house or has
 * extended their stay (room needs attention: refresh towels after
 * day 3, etc.).
 */
final class NotifyOnCheckInCompleted implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(GuestCheckedIn $event): void
    {
        $this->dispatcher->dispatch(
            template: \App\Domain\Notification\Enums\NotificationType::CHECK_IN_COMPLETED,
            establishmentId: $event->reservation->establishment_id,
            payload: [
                'user_ids' => $this->resolveHousekeepingUserIds($event->reservation->establishment_id),
                'summary' => sprintf(
                    'Client en chambre %s — %s',
                    $event->reservation->reference,
                    $event->reservation->guest_full_name,
                ),
                'reservation_id' => $event->reservation->id,
            ],
            route: '/reservations/' . $event->reservation->id,
            severity: 'info',
        );
    }

    private function resolveHousekeepingUserIds(string $establishmentId): array
    {
        return \App\Domain\Identity\Models\User::query()
            ->whereHas('establishments', function ($q) use ($establishmentId) {
                $q->where('establishment_id', $establishmentId)->where('active', true);
            })
            ->pluck('id')
            ->all();
    }
}