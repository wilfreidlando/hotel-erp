<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\LoginInput;
use App\Domain\Identity\Events\UserLoggedIn;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
            // Écart trouvé le 9 août 2026 (session parcours-portails,
            // M-EX-08 — même famille que M-EX-05/M-EX-06 côté groupe) :
            // à ce stade il n'existe encore aucun
            // `current_establishment_id`/`current_group_id` de
            // session — le login est justement ce qui doit le
            // déterminer. Sans bypass, la RLS sur `user_roles` et
            // `establishments` bloque `loadMissing(['userRoles.role',
            // 'establishments'])` plus bas : la réponse de connexion
            // renvoyait systématiquement `roles: []` et
            // `establishments: []`, et `pickDefaultEstablishmentId()`
            // ne trouvait jamais rien — la session posée ne portait
            // alors aucun établissement par défaut. Un utilisateur
            // doit toujours pouvoir résoudre SES PROPRES
            // rattachements pour se connecter (même principe que
            // l'action de création de tenant). `SET LOCAL` est correct ici : on est
            // déjà dans la transaction explicite de `$this->transaction()`.
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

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

            // Eager-load the establishments + roles so the
            // UserResource returned in the response (and embedded
            // in `meta.session` for the MFA branch) carries the
            // tenant context. The client uses this to pick the
            // default `establishmentId` for the session.
            $user->loadMissing(['userRoles.role', 'establishments']);

            // Back-office logins (no X-Establishment-Id header)
            // need a default establishment to bind the session
            // to. Pick the first active membership.
            if ($input->establishment_id === null || $input->establishment_id === '') {
                $input = new LoginInput(
                    email: $input->email,
                    password: $input->password,
                    device_name: $input->device_name,
                    establishment_id: $this->pickDefaultEstablishmentId($user),
                    ip_address: $input->ip_address,
                    user_agent: $input->user_agent,
                );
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
            // Écart trouvé le 9 août 2026 (session parcours-portails,
            // M-EX-09) : `refresh()` recharge chaque relation
            // marquée comme chargée (`userRoles`, `establishments`)
            // avec SA requête par défaut — sans la contrainte
            // imbriquée `.role` posée par le `loadMissing` plus haut.
            // Restait invisible tant que M-EX-08 bloquait ces
            // relations (collections vides, rien à charger en
            // lazy). Une fois les données réelles remontées, l'accès
            // à `$userRole->role` dans UserResource déclenchait une
            // LazyLoadingViolationException.
            'user' => $user->refresh()->loadMissing(['userRoles.role', 'establishments']),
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

    /**
     * Pick a sensible default establishment for a back-office user
     * login when no X-Establishment-Id was provided.
     *
     * Strategy:
     *   - Prefer the first ACTIVE pivot row (user_establishment)
     *     ordered by establishment name.
     *   - Fall back to the first establishment the user holds a
     *     formal RBAC role on (user_roles.establishment_id).
     *   - Fall back to the first establishment the user belongs
     *     to at all (regardless of active flag).
     *   - Returns null if the user is a platform-only admin
     *     (no establishment membership).
     */
    private function pickDefaultEstablishmentId(User $user): ?string
    {
        // 1) Active pivot row
        $pivot = DB::table('user_establishment')
            ->join('establishments', 'establishments.id', '=', 'user_establishment.establishment_id')
            ->where('user_establishment.user_id', $user->id)
            ->where('user_establishment.active', true)
            ->whereNull('user_establishment.left_at')
            ->orderBy('establishments.name')
            ->value('user_establishment.establishment_id');
        if ($pivot !== null) {
            return (string) $pivot;
        }

        // 2) First establishment via formal RBAC role
        $viaRole = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->whereNotNull('establishment_id')
            ->orderBy('granted_at')
            ->value('establishment_id');
        if ($viaRole !== null) {
            return (string) $viaRole;
        }

        // 3) Any establishment, regardless of active flag
        $any = DB::table('user_establishment')
            ->where('user_id', $user->id)
            ->orderBy('created_at')
            ->value('establishment_id');
        return $any !== null ? (string) $any : null;
    }
}
