<?php

declare(strict_types=1);

namespace App\Listeners\Identity;

use App\Domain\Identity\Events\UserLoggedIn;
use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Models\Notification;
use App\Mail\Identity\NewDeviceLoginEmail;
use App\Support\Mail\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

/**
 * D-086 — Notifie l'utilisateur d'une connexion depuis un
 * nouvel appareil. Deux canaux redondants :
 *
 *   1. **Notification in-DB** (table `notifications`) — visible
 *      côté front (M41), persiste après la session.
 *   2. **Email** (Mailable `NewDeviceLoginEmail`, via MailHog en
 *      dev, SMTP en prod) — utile si l'utilisateur n'est pas
 *      connecté au front au moment de la connexion, et trace
 *      d'audit côté SMTP.
 *
 * L'heuristique est volontairement simple : un "nouvel appareil"
 * = une combinaison (user_id, IP, user_agent) jamais vue
 * auparavant dans `user_sessions`. Si l'user_agent est null
 * (login API sans header), on ne notifie pas.
 *
 * On ne **fail-closed** pas sur erreur : un échec d'insertion
 * ne doit jamais bloquer un login réussi. Log warning, continue.
 */
final class NotifyNewDeviceLoginListener implements ShouldQueue
{
    public function __construct(
        private readonly MailService $mail,
    ) {}

    public function handle(UserLoggedIn $event): void
    {
        $userAgent = $event->userAgent;
        $ip = $event->ipAddress;

        if ($userAgent === null || $userAgent === '') {
            return;
        }

        try {
            $userId = $event->user->getKey();
            $userName = $event->user->name;
            $userEmail = $event->user->email;
            if (! is_string($userId) && ! is_int($userId)) {
                return;
            }
            $userIdStr = (string) $userId;

            $isNew = ! (bool) \App\Domain\Identity\Models\UserSession::query()
                ->where('user_id', $userIdStr)
                ->where('user_agent', $userAgent)
                ->where('ip_address', $ip)
                ->exists(); // @phpstan-ignore-line.method.exists.dynamic

            if (! $isNew) {
                return;
            }

            // 1. Notification in-DB
            $notification = Notification::withoutTenancy()->create([
                'user_id' => $userIdStr,
                'type' => NotificationType::NEW_DEVICE_LOGIN->value,
                'title' => 'Connexion depuis un nouvel appareil',
                'body' => sprintf(
                    'Connexion détectée depuis %s (%s). Si ce n\'était pas vous, révoquez la session depuis votre profil.',
                    $ip ?? 'IP inconnue',
                    $this->truncate($userAgent, 120),
                ),
                'payload' => [
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'session_id' => $event->sessionId,
                ],
            ]);
            Log::info('NewDeviceLoginListener — notification created', [
                'notification_id' => $notification->id,
            ]);

            // 2. Email via MailService (MailHog en dev, SMTP en prod)
            $this->mail->send(new NewDeviceLoginEmail(
                userName: $userName,
                recipientEmail: $userEmail,
                ipAddress: $ip ?? 'IP inconnue',
                userAgent: $this->truncate($userAgent, 200),
                loginAt: Carbon::now()->toDateTimeString(),
                sessionsUrl: rtrim((string) (Config::get('app.url') ?? ''), '/') . '/profile/sessions',
            ));
            Log::info('NewDeviceLoginListener — email queued', [
                'to' => $userEmail,
            ]);
        } catch (\Throwable $e) {
            Log::error('NotifyNewDeviceLoginListener failed', [
                'user_id' => $userIdStr ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            // On ne propage pas l'exception : un échec d'envoi
            // d'email ne doit jamais bloquer un login réussi.
        }
    }

    private function truncate(string $value, int $max): string
    {
        return strlen($value) > $max ? substr($value, 0, $max - 1) . '…' : $value;
    }
}
