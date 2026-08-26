<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Notifications\Services\NotificationDispatcher;
use App\Domain\Services\Events\RoomServiceOrderSettled;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Notifies the floor staff when a room service order is fully paid
 * and ready to be delivered.
 *
 * The notification carries:
 *   - the room number (where to deliver)
 *   - the order reference
 *   - the list of items (for the runner's tray prep)
 *
 * The notification channel is the establishment's default
 * (`NotificationDispatcher::dispatch` resolves it from
 * `Establishment.notification_channels`). For V1, no email/IM
 * integration is configured — the dispatcher logs the event with
 * structured fields so the KDS / Reverb bridge (when wired) can pick
 * it up.
 */
final class NotifyRoomServiceOrderReadyListener implements ShouldQueue
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(RoomServiceOrderSettled $event): void
    {
        /** @var \App\Domain\Services\Models\ServiceOrder $order */
        $order = $event->order;

        try {
            $this->dispatcher->dispatch(
                establishmentId: (string) $order->establishment_id,
                recipientUserId: (string) ($order->assigned_to_user_id ?? ''),
                templateCode: 'room_service.order_ready',
                payload: [
                    'order_id' => (string) $order->id,
                    'order_reference' => (string) $order->reference,
                    'room_number' => (string) ($order->room_number ?? ''),
                    'currency' => (string) $order->currency,
                    'total' => (string) $order->total,
                    'priority' => (string) $order->priority,
                    'lines' => $order->lines()->get()->map(fn ($l) => [
                        'item_name' => (string) $l->item_name,
                        'quantity' => (float) $l->quantity,
                    ])->all(),
                ],
            );
        } catch (\Throwable $e) {
            // Notification is best-effort. A failure here must not
            // roll back the source settle.
            Log::warning('settlement.notification.room_service.failed', [
                'order_id' => (string) $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
