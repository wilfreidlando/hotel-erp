<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\InviteUserInput;
use App\Domain\Identity\Events\UserInvited;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates a `user_invitations` row and emits `UserInvited` (which
 * carries the raw, one-time token). The queued listener is
 * responsible for sending the email.
 *
 *   - The cleartext token is generated here with 32 random bytes
 *     (URL-safe base64).
 *   - The DB stores only SHA-256(token).
 *   - The default URL the invitee clicks is
 *     {APP_URL}/invitations/accept?token={raw}.
 */
final class InviteUserAction extends BaseAction
{
    public function execute(InviteUserInput $input): UserInvitation
    {
        return $this->transaction(function () use ($input): UserInvitation {
            $role = Role::query()->find($input->role_id);
            if (! $role) {
                throw new RuntimeException(sprintf(
                    'Role %s does not exist.',
                    $input->role_id,
                ));
            }

            $rawToken = $this->generateToken();
            $tokenHash = hash('sha256', $rawToken);

            $invitation = UserInvitation::create([
                'establishment_id' => $input->establishment_id,
                'role_id' => $input->role_id,
                'email' => $input->email,
                'name' => $input->name,
                'token_hash' => $tokenHash,
                'invited_by' => $input->actor_id,
                'expires_at' => Carbon::now()->addHours($input->ttl_hours),
                'locale' => $input->locale,
                'metadata' => ['ip_address' => request()?->ip()],
            ]);

            $acceptUrl = $this->buildAcceptUrl($rawToken);

            $this->emit(new UserInvited(
                invitation: $invitation,
                rawToken: $rawToken,
                acceptUrl: $acceptUrl,
                actorId: $input->actor_id,
            ));

            return $invitation;
        });
    }

    private function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function buildAcceptUrl(string $rawToken): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        return $base . '/invitations/accept?token=' . urlencode($rawToken);
    }
}
