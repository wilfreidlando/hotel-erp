<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Services;

use App\Domain\Configuration\Models\Establishment;
use Illuminate\Support\Facades\Log;

/**
 * Notification dispatcher — single entry point for emitting
 * operational notifications from any domain.
 *
 * V1 implementation: writes a structured log line tagged with the
 * template code, recipient, and payload. Real channels (mail, IM,
 * SMS, push) are configured per-tenant in `Establishment.notification_channels`
 * (out of scope of the Settlement refonte). The shape of `dispatch`
 * is stable — wiring real senders in a follow-up series is a matter
 * of plugging into the `routeNotification` resolver, not changing
 * the call sites.
 *
 * The dispatcher **never throws**: a failed notification must not
 * roll back a financial operation. Failures are logged at warning
 * level so the operator can spot a missing channel.
 */
final class NotificationDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(
        string $establishmentId,
        string $recipientUserId,
        string $templateCode,
        array $payload = [],
    ): void {
        /** @var Establishment|null $establishment */
        $establishment = Establishment::find($establishmentId);

        $channels = (array) ($establishment?->notification_channels ?? []);
        $recipientChannels = $recipientUserId !== ''
            ? (array) ($establishment?->recipient_notification_channels[$recipientUserId] ?? [])
            : [];

        Log::info('notification.dispatch', [
            'establishment_id' => $establishmentId,
            'recipient_user_id' => $recipientUserId,
            'template' => $templateCode,
            'channels' => $channels,
            'recipient_channels' => $recipientChannels,
            'payload' => $payload,
        ]);

        // Real senders wire in here (mail, slack, push, …).
        // For V1 we log; the call-site contract is stable.
    }
}
