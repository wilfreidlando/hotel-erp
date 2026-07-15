<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\MfaDisabled;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;

/**
 * Disables MFA on a user account. Requires the current password
 * to authenticate the caller (prevents an attacker who stole a
 * session token from disabling MFA).
 */
final class DisableMfaAction extends BaseAction
{
    public function execute(string $userId, string $currentPassword, string $actorId): User
    {
        $user = User::findOrFail($userId);

        if (! password_verify($currentPassword, $user->password)) {
            throw new \App\Domain\Identity\Exceptions\InvalidCredentialsException(
                'Current password is required to disable MFA.'
            );
        }

        if (! $user->mfa_enabled && empty($user->mfa_secret)) {
            return $user;
        }

        $user->mfa_enabled = false;
        $user->mfa_secret = null;
        $user->save();

        $this->emit(new MfaDisabled(
            user: $user,
            actorId: $actorId,
        ));

        return $user;
    }
}
