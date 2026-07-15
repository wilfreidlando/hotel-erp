<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\MfaSetupVerified;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;
use PragmaRX\Google2FA\Google2FA;

/**
 * Confirms MFA setup by validating a TOTP code produced from the
 * freshly-issued secret. On success, sets `mfa_enabled = true`.
 *
 * This is a separate step from EnableMfaAction on purpose: the
 * authenticator app must be able to generate a code that matches
 * the persisted secret before we trust the setup.
 */
final class VerifyMfaSetupAction extends BaseAction
{
    public function __construct(
        private readonly Google2FA $google2fa = new Google2FA(),
    ) {}

    public function execute(string $userId, string $code, string $actorId): User
    {
        $user = User::findOrFail($userId);

        if (empty($user->mfa_secret)) {
            throw new \App\Domain\Identity\Exceptions\MfaNotEnabledException(
                'MFA setup has not been started for this user.'
            );
        }

        if ($user->mfa_enabled) {
            // Already enabled; treat as a no-op.
            return $user;
        }

        $valid = $this->google2fa->verifyKey($user->mfa_secret, $code);
        if (! $valid) {
            throw new \App\Domain\Identity\Exceptions\InvalidMfaCodeException(
                'The provided code does not match the MFA secret.'
            );
        }

        $user->mfa_enabled = true;
        $user->save();

        $this->emit(new MfaSetupVerified(
            user: $user,
            actorId: $actorId,
        ));

        return $user;
    }
}
