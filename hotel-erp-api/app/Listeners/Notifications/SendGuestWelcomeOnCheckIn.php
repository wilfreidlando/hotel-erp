<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Reservation\Events\GuestCheckedIn;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sprint M2-T7 — Welcome email/SMS to the guest on check-in.
 *
 * Listens to {@see GuestCheckedIn} (the domain-level "guest is in-house"
 * statement). Sends a welcome message via the configured
 * EmailTemplate/SMSTemplate (if any) using NotificationDispatcher.
 *
 * Silently does nothing when:
 *   - the guest has no email AND no phone
 *   - the establishment has no email_template/sms_template
 *     configured for the CHECK_IN_WELCOME template key
 */
final class SendGuestWelcomeOnCheckIn implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function handle(GuestCheckedIn $event): void
    {
        $reservation = $event->reservation;
        $guest = $reservation->guest;

        if ($guest === null) {
            return;
        }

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
            template: NotificationType::CHECK_IN_COMPLETED,
            establishmentId: $reservation->establishment_id,
            payload: [
                'recipients' => $recipients,
                'guest_name' => $guest->first_name ?? $reservation->guest_full_name ?? '',
                'reservation_reference' => $reservation->reference,
                'check_out_date' => $reservation->check_out_date?->format('Y-m-d'),
                'summary' => 'Bienvenue à '.$reservation->establishment?->name,
            ],
            route: '/reservations/'.$reservation->id,
            severity: 'info',
        );
    }
}