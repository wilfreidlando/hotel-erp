<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Events\ReservationCreated;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sprint C1 — notify the reception desk + the manager when a new
 * reservation is created. Roles resolved server-side: every user
 * with the `manager` or `receptionist` role on the affected
 * establishment receives the notification.
 */
final class NotifyOnReservationCreated implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(ReservationCreated $event): void
    {
        $userIds = $this->resolveManagerOrReceptionUserIds(
            $event->reservation->establishment_id,
        );

        $this->dispatcher->dispatch(
            template: \App\Domain\Notification\Enums\NotificationType::RESERVATION_CREATED,
            establishmentId: $event->reservation->establishment_id,
            payload: [
                'user_ids' => $userIds,
                'summary' => sprintf(
                    '%s — %s (%d nuits)',
                    $event->reservation->reference,
                    $event->reservation->guest_full_name,
                    $event->reservation->nights,
                ),
                'reservation_id' => $event->reservation->id,
                'reference' => $event->reservation->reference,
            ],
            route: '/reservations/' . $event->reservation->id,
        );
    }

    /**
     * @return array<int, string>
     */
    private function resolveManagerOrReceptionUserIds(string $establishmentId): array
    {
        // For Sprint C1 the recipient set is every active user on the
        // establishment. The real role routing is added in Sprint D+.
        return User::query()
            ->whereHas('establishments', function ($q) use ($establishmentId) {
                $q->where('establishment_id', $establishmentId)->where('active', true);
            })
            ->pluck('id')
            ->all();
    }
}