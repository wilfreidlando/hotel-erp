<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\EnableMfaInput;
use App\Domain\Identity\Events\MfaEnabled;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;
use PragmaRX\Google2FA\Google2FA;

/**
 * Enables Multi-Factor Authentication (TOTP) for a user.
 *
 * Vol.1 §Module 4:
 *   "Authentification renforcée (double facteur) pour les comptes
 *    sensibles (comptabilité, direction) et pour l'enrôlement d'un
 *    nouveau terminal."
 *
 * Flow:
 *   1. Caller passes the current password (defense in depth: prevents
 *      an attacker with a stolen session token from enrolling MFA
 *      and locking the legitimate user out).
 *   2. The action verifies the password against the user's hash.
 *   3. A new TOTP secret is generated and persisted (mfa_secret
 *      column on the user row, mfa_enabled stays false until
 *      VerifyMfaSetupAction confirms the user can produce a valid
 *      code from the secret).
 *   4. The plaintext secret + otpauth:// URL are returned so the
 *      caller can render a QR code for the authenticator app.
 *
 * The secret is never logged and never re-emitted once the user has
 * confirmed setup (VerifyMfaSetupAction will clear it from the
 * response context if needed).
 */
final class EnableMfaAction extends BaseAction
{
    public function __construct(
        private readonly Google2FA $google2fa = new Google2FA(),
    ) {}

    public function execute(EnableMfaInput $input): MfaSetupResult
    {
        $user = User::findOrFail($input->user_id);

        if (! password_verify($input->current_password, $user->password)) {
            throw new \App\Domain\Identity\Exceptions\InvalidCredentialsException(
                'Current password is required to enable MFA.'
            );
        }

        if ($user->mfa_enabled) {
            // Idempotent: re-enabling rotates the secret.
            $this->emit(new MfaEnabled(
                user: $user,
                actorId: $input->actor_id,
                rotated: true,
            ));
        }

        $secret = $this->google2fa->generateSecretKey(32);

        $user->mfa_secret = $secret;
        $user->save();

        $issuer = rawurlencode(config('app.name', 'Hotel ERP'));
        $label = rawurlencode($user->email);
        $otpauth = "otpauth://totp/{$issuer}:{$label}?secret={$secret}&issuer={$issuer}";

        $this->emit(new MfaEnabled(
            user: $user,
            actorId: $input->actor_id,
            rotated: false,
        ));

        return new MfaSetupResult(
            secret: $secret,
            otpauth_url: $otpauth,
        );
    }
}

/**
 * Value object returned to the caller (typically the controller
 * which serializes it to JSON for the QR-code endpoint).
 */
final readonly class MfaSetupResult
{
    public function __construct(
        public string $secret,
        public string $otpauth_url,
    ) {}
}
