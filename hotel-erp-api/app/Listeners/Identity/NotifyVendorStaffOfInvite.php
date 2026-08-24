<?php

declare(strict_types=1);

namespace App\Listeners\Identity;

use App\Domain\Identity\Events\VendorStaffInvited;
use App\Support\Mail\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends a password-reset link + role context to a freshly-invited
 * vendor staff member. Listens to {@see VendorStaffInvited}
 * (emitted by {@see \App\Domain\Identity\Actions\VendorStaffAction::invite}
 * which has the temporary password the super_admin set).
 *
 * (Currently a thin wrapper that re-uses the
 * {@see \App\Mail\Identity\WelcomeVendorStaffEmail} body. A future
 * improvement: include a "first-login" CTA that auto-redirects to
 * the change-password form.)
 */
final class NotifyVendorStaffOfInvite implements ShouldQueue
{
    public function __construct(
        private readonly MailService $mail,
    ) {}

    public function handle(VendorStaffInvited $event): void
    {
        // The "welcome vendor staff" body already explains the role
        // and links to the console. The password was set by the
        // super_admin and is in the audit log.
        $this->mail->send(new \App\Mail\Identity\WelcomeVendorStaffEmail(
            name: $event->user->name,
            roleLabel: $event->role->name,
            roleDescription: $event->role->description ?? '',
            recipientEmail: $event->user->email,
            loginUrl: rtrim((string) config('app.url'), '/') . '/login',
        ));
    }
}
