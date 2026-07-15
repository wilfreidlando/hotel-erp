<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\LoginInput;
use App\Domain\Identity\Events\UserLoggedIn;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Authenticates a back-office user and issues a Sanctum token.
 *
 * Flow:
 *   - Look up the user by email.
 *   - Verify the password (Laravel `Hash` facade).
 *   - Issue a new `personal_access_tokens` row (Sanctum).
 *   - Persist a `user_sessions` row (one per active login).
 *   - Update `last_login_at` / `last_login_ip` on the user.
 *   - Emit `UserLoggedIn`.
 *
 * Throws `ValidationException` on bad credentials — same error
 * message regardless of whether the email exists (no account
 * enumeration).
 */
final class LoginAction extends BaseAction
{
    /**
     * Vol.1 §Module 4:
     *   - When the user has `mfa_enabled = true`, step 1 of the login
     *     returns a short-lived challenge token instead of a real
     *     Sanctum access token. The client must post it back to
     *     MfaLoginChallengeAction with a valid TOTP code.
     *   - The response shape therefore depends on the user's MFA state:
     *     - `mfa_required = true`  → { mfa_required, challenge_token, expires_in }
     *     - otherwise                → { user, token, session }
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function execute(LoginInput $input): array
    {
        return $this->transaction(function () use ($input): array {
            $user = User::query()
                ->where('email', $input->email)
                ->first();

            // Single error path to avoid account enumeration.
            $invalid = fn () => throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);

            if (! $user) {
                $invalid();
            }

            if (! Hash::check($input->password, $user->password)) {
                $invalid();
            }

            if (method_exists($user, 'trashed') && $user->trashed()) {
                $invalid();
            }

            // MFA branch: issue a one-time challenge token, do NOT
            // issue a Sanctum access token yet.
            if ($user->mfa_enabled && ! empty($user->mfa_secret)) {
                return $this->issueMfaChallenge($user, $input);
            }

            return $this->issueFullSession($user, $input);
        });
    }

    /**
     * Issue a one-time, short-lived challenge token for the MFA flow.
     *
     * @return array{mfa_required: true, challenge_token: string, expires_in: int}
     */
    private function issueMfaChallenge(User $user, LoginInput $input): array
    {
        $plain = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plain);
        $ttlMinutes = 5;

        \App\Domain\Identity\Models\MfaChallengeToken::create([
            'user_id' => $user->id,
            'establishment_id' => $input->establishment_id,
            'token_hash' => $hash,
            'expires_at' => Carbon::now()->addMinutes($ttlMinutes),
            'created_at' => Carbon::now(),
        ]);

        return [
            'mfa_required' => true,
            'challenge_token' => $plain,
            'expires_in' => $ttlMinutes * 60,
        ];
    }

    /**
     * @return array{user: User, token: string, session: UserSession}
     */
    private function issueFullSession(User $user, LoginInput $input): array
    {
        $tokenName = $input->device_name !== null && $input->device_name !== ''
            ? 'web:' . $input->device_name
            : 'web';

        $accessToken = $user->createToken($tokenName);
        $tokenPlain = $accessToken->plainTextToken;

        $session = UserSession::create([
            'user_id' => $user->id,
            'token_id' => $accessToken->accessToken->id,
            'establishment_id' => $input->establishment_id,
            'ip_address' => $input->ip_address,
            'user_agent' => $input->user_agent,
            'device_name' => $input->device_name,
            'platform' => $this->detectPlatform($input->user_agent),
            'browser' => $this->detectBrowser($input->user_agent),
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
            establishmentId: (string) ($input->establishment_id ?? ''),
        ));

        return [
            'user' => $user->refresh(),
            'token' => $tokenPlain,
            'session' => $session,
        ];
    }

    private function detectPlatform(?string $userAgent): ?string
    {
        if (! $userAgent) {
            return null;
        }

        return match (true) {
            str_contains($userAgent, 'Windows') => 'windows',
            str_contains($userAgent, 'Mac') => 'macos',
            str_contains($userAgent, 'Linux') => 'linux',
            str_contains($userAgent, 'Android') => 'android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'ios',
            default => null,
        };
    }

    private function detectBrowser(?string $userAgent): ?string
    {
        if (! $userAgent) {
            return null;
        }

        return match (true) {
            str_contains($userAgent, 'Edg/') => 'edge',
            str_contains($userAgent, 'Chrome/') => 'chrome',
            str_contains($userAgent, 'Firefox/') => 'firefox',
            str_contains($userAgent, 'Safari/') => 'safari',
            default => null,
        };
    }
}
