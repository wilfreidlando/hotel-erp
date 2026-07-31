<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Folio\Events\FolioClosed;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sprint C1 — notify the manager when a folio closes (guest paid +
 * left). Triggers a re-broadcast of the revenue line in the BI feed.
 */
final class NotifyOnFolioClosed implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(FolioClosed $event): void
    {
        $this->dispatcher->dispatch(
            template: \App\Domain\Notification\Enums\NotificationType::FOLIO_CLOSED,
            establishmentId: $event->folio->establishment_id,
            payload: [
                'user_ids' => $this->resolveManagers($event->folio->establishment_id),
                'summary' => sprintf(
                    'Folio %s soldé — %d %s',
                    $event->folio->id,
                    $event->folio->balance_cents / 100,
                    $event->folio->currency,
                ),
                'folio_id' => $event->folio->id,
                'reservation_id' => $event->folio->reservation_id,
            ],
            route: '/billing/folios/' . $event->folio->id,
            severity: 'info',
        );
    }

    private function resolveManagers(string $establishmentId): array
    {
        return \App\Domain\Identity\Models\User::query()
            ->whereHas('establishments', function ($q) use ($establishmentId) {
                $q->where('establishment_id', $establishmentId)->where('active', true);
            })
            ->pluck('id')
            ->all();
    }
}