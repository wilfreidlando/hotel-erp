<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\Inputs\AcceptInvitationInput;
use App\Domain\Identity\Actions\Inputs\EnableMfaInput;
use App\Domain\Identity\Actions\Inputs\LoginInput;
use App\Domain\Identity\Actions\Inputs\LogoutInput;
use App\Domain\Identity\Actions\Inputs\MfaChallengeInput;
use App\Domain\Identity\Actions\Inputs\SignupInput;
use App\Domain\Identity\Actions\AcceptInvitationAction;
use App\Domain\Identity\Actions\DisableMfaAction;
use App\Domain\Identity\Actions\EnableMfaAction;
use App\Domain\Identity\Actions\LoginAction;
use App\Domain\Identity\Actions\LogoutAction;
use App\Domain\Identity\Actions\MfaLoginChallengeAction;
use App\Domain\Identity\Actions\RefreshAuthTokenAction;
use App\Domain\Identity\Actions\RequestPasswordResetAction;
use App\Domain\Identity\Actions\ResetPasswordAction;
use App\Domain\Identity\Actions\SignupAction;
use App\Domain\Identity\Actions\VerifyMfaSetupAction;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Services\PermissionChecker;
use App\Support\Tenancy\Contracts\TenancyContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\AcceptInvitationRequest;
use App\Http\Requests\Api\V1\Identity\DisableMfaRequest;
use App\Http\Requests\Api\V1\Identity\EnableMfaRequest;
use App\Http\Requests\Api\V1\Identity\LoginRequest;
use App\Http\Requests\Api\V1\Identity\MfaChallengeRequest;
use App\Http\Requests\Api\V1\Identity\RequestPasswordResetRequest;
use App\Http\Requests\Api\V1\Identity\ResetPasswordRequest;
use App\Http\Requests\Api\V1\Identity\SignupRequest;
use App\Http\Requests\Api\V1\Identity\VerifyMfaSetupRequest;
use App\Http\Resources\Identity\SessionResource;
use App\Http\Resources\Identity\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

/**
 * Auth API (Module 4 — login / logout / refresh / me).
 *
 * Thin controller — every endpoint delegates to a single Action.
 * Pattern: FormRequest → Input DTO → Action → Resource.
 */
final class AuthController extends Controller
{
    /**
     * POST /auth/signup
     *
     * Public, rate-limited self-service tenant provisioning
     * (Sprint 6B-1). The endpoint is documented in
     * `docs/decisions/0005-api-response-format.md` and gated by
     * the `throttle:signup` limiter declared in `routes/api.php`.
     *
     * On success, returns the same envelope as `/auth/login`
     * (user + meta.token + meta.session) so the client can
     * persist the session and skip a follow-up login call.
     */
    public function signup(SignupRequest $request, SignupAction $action): JsonResponse
    {
        $input = SignupInput::fromRequest($request);
        $result = $action->execute($input);

        return (new UserResource($result->user))
            ->additional([
                'meta' => [
                    'token' => $result->token,
                    'session' => (new SessionResource($result->session))->resolve($request),
                    'tenant' => [
                        'group_id' => $result->group->id,
                        'establishment_id' => $result->establishment->id,
                        'subscription_id' => $result->subscription->id,
                        'plan_code' => $result->subscription->plan?->code,
                        'trial_ends_at' => $result->subscription->trial_ends_at?->toIso8601String(),
                    ],
                ],
            ])
            ->response();
    }

    /**
     * POST /auth/login
     *
     * If the user has `mfa_enabled = true`, the response is a
     * challenge envelope:
     *   { mfa_required: true, challenge_token, expires_in }
     * The client must then POST to /auth/mfa/challenge with the
     * challenge_token + TOTP code to obtain the real session.
     *
     * Otherwise the response is the normal session envelope
     * (user + token + session).
     */
    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $input = LoginInput::fromRequest($request);
        $result = $action->execute($input);

        if (($result['mfa_required'] ?? false) === true) {
            return response()->json([
                'data' => [
                    'mfa_required' => true,
                    'challenge_token' => $result['challenge_token'],
                    'expires_in' => $result['expires_in'],
                ],
            ], 202);
        }

        return (new UserResource($result['user']))
            ->additional([
                'meta' => [
                    'token' => $result['token'],
                    'session' => (new SessionResource($result['session']))->resolve($request),
                ],
            ])
            ->response();
    }

    /**
     * POST /auth/logout
     */
    public function logout(Request $request, LogoutAction $action): JsonResponse
    {
        $user = $request->user();
        $sessionId = $request->header('X-Session-Id');
        $revokeAll = $request->boolean('revoke_all_sessions');

        $action->execute(new LogoutInput(
            user_id: (string) $user->getAuthIdentifier(),
            session_id: $sessionId,
            revoke_all_sessions: $revokeAll,
            actor_id: (string) $user->getAuthIdentifier(),
            reason: 'logout',
        ));

        $user->currentAccessToken()?->delete();

        return response()->json([
            'data' => ['revoked' => true],
        ]);
    }

    /**
     * POST /auth/refresh
     */
    public function refresh(Request $request, RefreshAuthTokenAction $action): JsonResponse
    {
        $user = $request->user();
        $currentTokenId = $user?->currentAccessToken()?->id;
        $deviceName = $request->input('device_name');

        $result = $action->execute($user, $currentTokenId !== null ? (string) $currentTokenId : null, $deviceName);

        return (new UserResource($result['user']))
            ->additional([
                'meta' => [
                    'token' => $result['token'],
                ],
            ])
            ->response();
    }

    /**
     * GET /auth/me
     *
     * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
     * réponse expose les permissions effectives du contexte courant
     * (`scope` + `perimeter_id`) pour permettre au front d'exploiter
     * `usePermission()` et `<Permission>` sans round-trip par page.
     *
     * Périmètre résolu comme suit :
     *  - `is_platform_admin` (User colonne legacy) → `RoleScope::PLATFORM`.
     *  - sinon, `current_establishment_id` (X-Establishment-Id) →
     *    `RoleScope::ESTABLISHMENT` (cas hôtellerie).
     *  - sinon, périmètre non résolu → `permissions: []` (fail-closed,
     *    cohérent avec `PermissionChecker::computeEffectivePermissions`).
     *
     * Note de format : on enrichit la réponse `data` (l'envelope
     * standard `UserResource`) avec les champs `permissions` /
     * `scope` / `perimeter_id` au niveau `data.*` — le front a ainsi
     * un seul endroit où lire l'identité utilisateur + ses
     * permissions effectives, sans aller fouiller dans `meta`.
     */
    public function me(Request $request, PermissionChecker $checker, TenancyContext $tenancy): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['userRoles.role', 'establishments', 'userRoles.role.permissions']);

        // Résolution du scope courant.
        $scope = $user->isPlatformAdmin()
            ? RoleScope::PLATFORM
            : RoleScope::ESTABLISHMENT;
        $perimeterId = $scope === RoleScope::ESTABLISHMENT
            ? $tenancy->currentEstablishmentId()
            : null;

        $effectivePermissions = $checker->effectivePermissions(
            $user,
            $perimeterId,
            $scope,
        );

        $base = (new UserResource($user))->resolve($request);

        return response()->json([
            'data' => array_merge($base, [
                'permissions' => $effectivePermissions,
                'scope' => $scope->value,
                'perimeter_id' => $perimeterId,
            ]),
        ]);
    }

    /**
     * POST /auth/password/request-reset
     */
    public function requestPasswordReset(
        RequestPasswordResetRequest $request,
        RequestPasswordResetAction $action,
    ): JsonResponse {
        $action->execute(new RequestPasswordResetInput(
            email: (string) $request->input('email'),
            locale: (string) ($request->input('locale') ?? app()->getLocale()),
            ip_address: $request->ip(),
        ));

        // Always 200 — no account enumeration.
        return response()->json([
            'data' => ['sent' => true],
        ]);
    }

    /**
     * POST /auth/password/reset
     */
    public function resetPassword(
        ResetPasswordRequest $request,
        ResetPasswordAction $action,
    ): JsonResponse {
        $user = $action->execute(new ResetPasswordInput(
            raw_token: (string) $request->input('token'),
            email: (string) $request->input('email'),
            new_password: (string) $request->input('new_password'),
        ));

        return (new UserResource($user))->response();
    }

    /**
     * POST /auth/invitations/accept
     * (public — the token is the proof of authorisation)
     */
    public function acceptInvitation(
        AcceptInvitationRequest $request,
        AcceptInvitationAction $action,
    ): JsonResponse {
        $result = $action->execute(new AcceptInvitationInput(
            raw_token: (string) $request->input('token'),
            name: (string) ($request->input('name') ?? ''),
            password: (string) $request->input('password'),
            locale: $request->input('locale'),
        ));

        return (new UserResource($result['user']))->response();
    }

    // ─── MFA (Vol.1 §Module 4) ───────────────────────────────────────────

    /**
     * Step 1 of the MFA login: the client posts the challenge_token
     * + TOTP code. On success, the real Sanctum access token is
     * returned (in the same shape as a normal /auth/login response).
     *
     * POST /auth/mfa/challenge
     */
    public function mfaChallenge(
        MfaChallengeRequest $request,
        MfaLoginChallengeAction $action,
    ): JsonResponse {
        $input = MfaChallengeInput::fromRequest($request);
        $result = $action->execute($input);

        return (new UserResource($result['user']))
            ->additional([
                'meta' => [
                    'token' => $result['token'],
                    'session' => (new SessionResource($result['session']))->resolve($request),
                ],
            ])
            ->response();
    }

    /**
     * Start MFA enrollment. The caller re-enters their current
     * password to confirm. The response contains the TOTP secret
     * and otpauth:// URL the authenticator app scans.
     *
     * POST /auth/mfa/enable
     */
    public function enableMfa(
        EnableMfaRequest $request,
        EnableMfaAction $action,
    ): JsonResponse {
        $input = EnableMfaInput::fromRequest($request);
        $result = $action->execute($input);

        return response()->json([
            'data' => [
                'secret' => $result->secret,
                'otpauth_url' => $result->otpauth_url,
            ],
        ]);
    }

    /**
     * Confirm MFA setup. The caller submits a 6-digit TOTP code
     * produced from the freshly-issued secret. On success, the
     * user's `mfa_enabled` flag flips to true.
     *
     * POST /auth/mfa/verify-setup
     */
    public function verifyMfaSetup(
        VerifyMfaSetupRequest $request,
        VerifyMfaSetupAction $action,
    ): JsonResponse {
        $user = $request->user();
        $action->execute(
            (string) $user->getAuthIdentifier(),
            (string) $request->input('code'),
            (string) $user->getAuthIdentifier(),
        );

        return response()->json(['data' => ['mfa_enabled' => true]]);
    }

    /**
     * Disable MFA on the authenticated user. Requires the
     * current password to authenticate the caller.
     *
     * DELETE /auth/mfa
     */
    public function disableMfa(
        DisableMfaRequest $request,
        DisableMfaAction $action,
    ): JsonResponse {
        $user = $request->user();
        $action->execute(
            (string) $user->getAuthIdentifier(),
            (string) $request->input('current_password'),
            (string) $user->getAuthIdentifier(),
        );

        return response()->json(['data' => ['mfa_enabled' => false]]);
    }
}
