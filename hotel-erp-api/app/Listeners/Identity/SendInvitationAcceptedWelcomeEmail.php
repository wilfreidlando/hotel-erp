<?php

declare(strict_types=1);

namespace App\Listeners\Identity;

use App\Domain\Identity\Events\UserInvitationAccepted;
use App\Mail\Identity\WelcomeGenericEmail;
use App\Support\Mail\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Welcome email to a user who just accepted their invitation
 * (they had a `user_invitations` row waiting). The mailer is the
 * simple generic welcome — the rich onboarding happens inside
 * the app after they log in.
 */
final class SendInvitationAcceptedWelcomeEmail implements ShouldQueue
{
    public function __construct(
        private readonly MailService $mail,
    ) {}

    public function handle(UserInvitationAccepted $event): void
    {
        $user = $event->user;
        $this->mail->send(new WelcomeGenericEmail(
            name: $user->name,
            recipientEmail: $user->email,
            loginUrl: rtrim((string) config('app.url'), '/') . '/login',
        ));
    }
}
