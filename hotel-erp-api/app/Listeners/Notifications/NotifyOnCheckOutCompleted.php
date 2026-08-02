<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Reservation\Events\CheckOutCompleted;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sprint M2-T8 — Satisfaction survey trigger.
 *
 * Fired after a successful check-out. Sends a single notification to
 * the guest (when their email/phone is known) with a link to a survey
 * that collects the NPS-style rating used by the Reputation module
 * (Sprint C6).
 *
 * Idempotent on (reservation_id, 'check_out_survey'): the
 * NotificationDispatcher dedupes by (template_key, entity_id) to
 * avoid double-pings if the listener is replayed.
 *
 * Anonymous / walk-in guests (no email, no phone) silently receive
 * nothing — we don't want to spam a non-addressable record.
 */
final class NotifyOnCheckOutCompleted implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(CheckOutCompleted $event): void
    {
        $reservation = $event->reservation;
        $guest = $reservation->guest;

        if ($guest === null) {
            return;
        }

        $payload = [
            'summary' => sprintf(
                'Merci pour votre séjour — comment évaluez-vous votre expérience ?'
            ),
            'reservation_id' => $reservation->id,
            'guest_id' => $guest->id,
            'survey_url' => sprintf(
                '%s/surveys/%s',
                rtrim((string) config('app.frontend_url', 'https://app.hotel-erp.com'), '/'),
                $reservation->id,
            ),
        ];

        $recipients = [];
        if (! empty($guest->email)) {
            $recipients[] = ['channel' => 'email', 'address' => $guest->email];
        }
        if (! empty($guest->phone)) {
            $recipients[] = ['channel' => 'sms', 'address' => $guest->phone];
        }

        if ($recipients === []) {
            return;
        }

        $this->dispatcher->dispatch(
            template: NotificationType::CHECK_OUT_SURVEY_REQUEST,
            establishmentId: $reservation->establishment_id,
            payload: array_merge($payload, ['recipients' => $recipients]),
            route: '/reservations/' . $reservation->id,
            severity: 'info',
        );
    }
}