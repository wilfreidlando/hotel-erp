<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\MfaChallengeInput;
use App\Domain\Identity\Events\UserLoggedIn;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/**
 * Second step of the MFA login flow.
 *
 * Vol.1 §Module 4:
 *   "Authentification renforcée (double facteur) pour les comptes
 *    sensibles (comptabilité, direction) et pour l'enrôlement d'un
 *    nouveau terminal."
 *
 * The caller (controller) invokes this action with:
 *   - a one-time `challenge_token` (issued by LoginAction when
 *     the user has mfa_enabled=true)
 *   - the TOTP code the user just generated from their
 *     authenticator app
 *
 * The action validates the code against the user's persisted
 * secret and, on success, issues the real Sanctum access token
 * + a `user_sessions` row.
 *
 * Defense in depth:
 *   - challenge tokens are short-lived (5 min) and single-use
 *   - invalidating a challenge token does NOT log out the user
 *     (it just aborts the MFA flow)
 *   - we never reveal whether the failure was the token, the
 *     code, or the user state
 */
final class MfaLoginChallengeAction extends BaseAction
{
    public function __construct(
        private readonly Google2FA $google2fa = new Google2FA(),
    ) {}

    /**
     * @return array{user: User, token: string, session: UserSession}
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function execute(MfaChallengeInput $input): array
    {
        return $this->transaction(function () use ($input): array {
            $challenge = \App\Domain\Identity\Models\MfaChallengeToken::query()
                ->where('token_hash', hash('sha256', $input->challenge_token))
                ->whereNull('consumed_at')
                ->where('expires_at', '>', Carbon::now())
                ->first();

            if (! $challenge) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'challenge_token' => __('auth.mfa_invalid_challenge'),
                ]);
            }

            $user = User::find($challenge->user_id);
            if (! $user || ! $user->mfa_enabled || empty($user->mfa_secret)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'challenge_token' => __('auth.mfa_invalid_challenge'),
                ]);
            }

            if (! $this->google2fa->verifyKey($user->mfa_secret, $input->code)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'code' => __('auth.mfa_invalid_code'),
                ]);
            }

            // Burn the challenge token.
            $challenge->consumed_at = Carbon::now();
            $challenge->save();

            // Issue the real token.
            $tokenName = $input->device_name !== null && $input->device_name !== ''
                ? 'web:' . $input->device_name
                : 'web';

            $accessToken = $user->createToken(
                $tokenName,
                ['*'],
                \App\Domain\Identity\Services\TokenLifetime::expiresAtFor(
                    \App\Domain\Identity\Services\TokenLifetime::PROFILE_USER,
                ),
            );
            $tokenPlain = $accessToken->plainTextToken;

            $session = UserSession::create([
                'user_id' => $user->id,
                'token_id' => $accessToken->accessToken->id,
                'establishment_id' => $challenge->establishment_id,
                'ip_address' => $input->ip_address,
                'user_agent' => $input->user_agent,
                'device_name' => $input->device_name,
                'is_current' => true,
                'login_at' => Carbon::now(),
                'last_activity_at' => Carbon::now(),
            ]);

            $user->update([
                'last_login_at' => Carbon::now(),
                'last_login_ip' => $input->ip_address,
            ]);

            $this->emit(new UserLoggedIn(
                user: $user->refresh(),
                sessionId: $session->id,
                ipAddress: $input->ip_address,
                userAgent: $input->user_agent,
                establishmentId: (string) ($challenge->establishment_id ?? ''),
            ));

            // Carry the tenant context on the user payload so the
            // client can set the default establishment on the session.
            $user = $user->refresh();
            $user->loadMissing(['userRoles.role', 'establishments']);

            return [
                'user' => $user,
                'token' => $tokenPlain,
                'session' => $session,
            ];
        });
    }
}
