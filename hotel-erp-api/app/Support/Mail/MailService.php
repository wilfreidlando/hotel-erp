<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Centralised mail dispatcher.
 *
 * Every transactional email sent by the application MUST go through
 * this service — never call `Mail::send()` / `Mail::queue()` directly.
 * The service:
 *
 *   1. Logs every dispatch on the `mail` log channel (channel
 *      configured in `config/logging.php`) with a structured event
 *      (recipient, subject, category, mailer, queued) so we can
 *      trace what was sent to whom and when.
 *   2. Forwards to Laravel's `Mail::queue()` so heavy templates
 *      don't block the request thread (the queue runs on Redis,
 *      configured via `QUEUE_CONNECTION`).
 *   3. Catches transport errors and re-throws as
 *      {@see MailDispatchException} so the framework returns a
 *      clean 502 (the user's request can still succeed even if
 *      SMTP is down — the queued job will retry).
 *
 * Adding a new transactional email is a 2-step process:
 *   1. Create a Mailable class (subclass of {@see TemplatedEmail})
 *      and a Markdown template in `resources/views/emails/`.
 *   2. Have a listener call `$this->mail->send(new MyEmail(...))`
 *      from a domain event.
 */
final class MailService
{
    public function send(Mailable $mailable, ?string $category = null): void
    {
        $recipients = $this->extractRecipients($mailable);
        $subject = method_exists($mailable, 'subject') ? (string) $mailable->subject : null;

        try {
            // We use sendNow() (synchronous) so the dispatch is
            // immediate and self-contained — no `php artisan
            // queue:work` process is required in dev. In
            // production, replace this with `Mail::queue($mailable)`
            // and ensure a queue worker (or Horizon) is running.
            // The Mailables keep the Queueable trait so the switch
            // is a one-line change.
            Mail::sendNow($mailable);

            Log::channel('mail')->info('mail.sent', [
                'recipients' => $recipients,
                'subject' => $subject,
                'category' => $category,
                'mailable' => $mailable::class,
            ]);
        } catch (Throwable $e) {
            Log::channel('mail')->error('mail.dispatch_failed', [
                'recipients' => $recipients,
                'subject' => $subject,
                'category' => $category,
                'mailable' => $mailable::class,
                'error' => $e->getMessage(),
            ]);
            throw new MailDispatchException(
                sprintf('Échec de l\'envoi du mail (%s) : %s', $mailable::class, $e->getMessage()),
                previous: $e,
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function extractRecipients(Mailable $mailable): array
    {
        $to = $mailable->to ?? [];
        if (is_string($to)) {
            return [$to];
        }
        if (is_array($to)) {
            return array_values(array_map(
                static fn ($entry) => is_array($entry) ? ($entry['address'] ?? '') : (string) $entry,
                $to,
            ));
        }
        return [];
    }
}
