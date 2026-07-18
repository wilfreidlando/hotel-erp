<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Actions\Inputs\SignupInput;
use App\Domain\Identity\Events\TenantProvisioned;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Events\UserLoggedIn;
use App\Domain\Identity\Exceptions\EmailAlreadyTakenException;
use App\Domain\Identity\Exceptions\InvalidSignupPlanException;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Self-service tenant provisioning (Sprint 6B-1).
 *
 * The action is the single source of truth for "what happens when
 * a hotel owner signs up". It runs entirely in ONE database
 * transaction so that either:
 *
 *   - everything is provisioned (Group + Establishment + User +
 *     legacy pivot + formal RBAC + trial Subscription + Sanctum
 *     token + session row) and a coherent tenant is born, or
 *   - nothing is provisioned and the client gets a clean 422/409.
 *
 * RLS posture: there is no tenant yet at the start of the action,
 * so we set `app.bypass_rls = 'true'` for the duration of the
 * transaction. `SET LOCAL` guarantees the bypass is dropped as
 * soon as the transaction commits or rolls back — no risk of
 * bleeding into a subsequent request.
 *
 * Failure modes:
 *   - email collision            → {@see EmailAlreadyTakenException} (409)
 *   - plan not found / not public → {@see InvalidSignupPlanException} (422)
 *   - any other persistence error → transaction rolls back, raw
 *     QueryException is re-thrown for the framework to surface as
 *     a 500.
 */
final class SignupAction extends BaseAction
{
    public function execute(SignupInput $input): SignupResult
    {
        return $this->transaction(function () use ($input): SignupResult {
            // ---- 0) RLS bypass for the duration of the transaction ----
            // The new tenant doesn't exist yet — there is no
            // current_establishment_id to bind. We tell Postgres to
            // skip the RLS policies on the operational tables for
            // this transaction only.
            DB::statement("SET LOCAL app.bypass_rls = 'true'");

            // ---- 1) Resolve the plan ------------------------------------
            $plan = Plan::query()
                ->where('code', $input->planCode)
                ->where('is_active', true)
                ->where('is_public', true)
                ->first();
            if ($plan === null) {
                throw new InvalidSignupPlanException(
                    "Plan '{$input->planCode}' is not available for self-service signup."
                );
            }

            // ---- 2) Pre-check email uniqueness --------------------------
            // The unique index on `users.email` is the source of
            // truth — but we want a clean domain exception, not a
            // raw QueryException. The `whereNull('deleted_at')`
            // excludes soft-deleted accounts so a deleted owner
            // can re-register (in practice, we keep the row and
            // require recovery via the support flow).
            $existing = User::query()
                ->where('email', $input->email)
                ->whereNull('deleted_at')
                ->exists();
            if ($existing) {
                throw new EmailAlreadyTakenException(
                    "An account already exists for {$input->email}."
                );
            }

            // ---- 3) Group -----------------------------------------------
            $group = Group::create([
                'name' => $input->hotelName,
                'legal_name' => $input->hotelName,
                'country_code' => $input->countryCode,
                'status' => 'active',
                'settings' => [
                    'origin' => 'self_service_signup',
                    'signup_locale' => $input->locale,
                ],
            ]);

            // ---- 4) Establishment ---------------------------------------
            $now = Carbon::now();
            $trialEndsAt = $now->copy()->addDays($plan->trial_days);
            $establishment = Establishment::create([
                'group_id' => $group->id,
                'name' => $input->hotelName,
                'legal_name' => $input->hotelName,
                'country_code' => $input->countryCode,
                'timezone' => self::defaultTimezoneFor($input->countryCode),
                'currency' => $input->currency,
                'star_rating' => null,
                'category' => self::guessCategory($input->hotelName),
                'status' => Establishment::STATUS_ACTIVE,
                'check_in_time' => '15:00:00',
                'check_out_time' => '11:00:00',
            ]);

            // ---- 5) User (owner) ----------------------------------------
            try {
                $user = User::create([
                    'name' => $input->userName,
                    'email' => $input->email,
                    'password' => Hash::make($input->password),
                    'locale' => $input->locale ?? 'fr',
                    'is_platform_admin' => false,
                    'mfa_enabled' => false,
                    'email_verified_at' => $now, // implicit — they just proved control of the inbox
                    'last_login_at' => $now,
                    'last_login_ip' => $input->ipAddress,
                ]);
            } catch (QueryException $e) {
                // Race condition: another signup used the same email
                // between the pre-check and the INSERT.
                if ($this->isUniqueViolation($e)) {
                    throw new EmailAlreadyTakenException(
                        "An account already exists for {$input->email}."
                    );
                }
                throw $e;
            }

            $this->emit(new UserCreated(
                user: $user,
                origin: 'self_service_signup',
                actorId: $user->id,
            ));

            // ---- 6) Legacy pivot (user_establishment) -------------------
            // Retained because the `Establishment::users()` relation +
            // a few legacy code paths still read from it. The formal
            // RBAC path (`user_roles`) is the source of truth.
            UserEstablishment::create([
                'user_id' => $user->id,
                'establishment_id' => $establishment->id,
                'role' => 'owner',
                'department_id' => null,
                'active' => true,
                'joined_at' => $now,
                'left_at' => null,
            ]);

            // ---- 7) Formal RBAC role grants -----------------------------
            // Owners get BOTH the `group_admin` role (on the
            // group) and the `establishment_admin` role (on the
            // hotel). The first gives them group-level operations
            // (multi-tenant reporting, add a new hotel, etc.); the
            // second is the operational admin of THIS hotel.
            $groupAdminRole = Role::findBySlug(Role::SLUG_GROUP_ADMIN);
            $estAdminRole = Role::findBySlug(Role::SLUG_ESTABLISHMENT_ADMIN);

            if ($groupAdminRole !== null) {
                UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $groupAdminRole->id,
                    'establishment_id' => $establishment->id,
                    'department_id' => null,
                    'granted_at' => $now,
                    'granted_by' => null,
                    'expires_at' => null,
                    'revoked_at' => null,
                ]);
            }
            if ($estAdminRole !== null) {
                UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $estAdminRole->id,
                    'establishment_id' => $establishment->id,
                    'department_id' => null,
                    'granted_at' => $now,
                    'granted_by' => null,
                    'expires_at' => null,
                    'revoked_at' => null,
                ]);
            }

            // ---- 8) Trial subscription ----------------------------------
            // `current_period_*` mirrors the trial window so the
            // billing engine can run on a single code path
            // regardless of status (trialing / active / past_due).
            $subscription = Subscription::create([
                'id' => (string) Str::uuid(),
                'plan_id' => $plan->id,
                'establishment_id' => $establishment->id,
                'status' => Subscription::STATUS_TRIALING,
                'trial_ends_at' => $trialEndsAt,
                'current_period_starts_at' => $now,
                'current_period_ends_at' => $trialEndsAt,
                'metadata' => [
                    'origin' => 'self_service_signup',
                    'signup_ip' => $input->ipAddress,
                    'plan_code_at_signup' => $plan->code,
                ],
            ]);

            // ---- 9) Sanctum access token + user session -----------------
            $tokenName = $input->userAgent !== null && $input->userAgent !== ''
                ? 'signup:' . substr($input->userAgent, 0, 64)
                : 'signup';
            $accessToken = $user->createToken($tokenName);
            $tokenPlain = $accessToken->plainTextToken;
            $session = UserSession::create([
                'user_id' => $user->id,
                'token_id' => $accessToken->accessToken->id,
                'establishment_id' => $establishment->id,
                'ip_address' => $input->ipAddress,
                'user_agent' => $input->userAgent,
                'device_name' => null,
                'platform' => null,
                'browser' => null,
                'is_current' => true,
                'login_at' => $now,
                'last_activity_at' => $now,
            ]);

            // ---- 10) Reload + emit domain events ------------------------
            $user->refresh()->loadMissing(['userRoles.role', 'establishments']);
            $establishment->refresh();

            $this->emit(new UserLoggedIn(
                user: $user,
                sessionId: $session->id,
                ipAddress: $input->ipAddress,
                userAgent: $input->userAgent,
                establishmentId: $establishment->id,
            ));
            $this->emit(new TenantProvisioned(
                group: $group,
                establishment: $establishment,
                owner: $user,
                subscription: $subscription,
                establishmentId: $establishment->id,
            ));

            return new SignupResult(
                user: $user,
                group: $group,
                establishment: $establishment,
                subscription: $subscription,
                token: $tokenPlain,
                session: $session,
            );
        });
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        // PostgreSQL SQLSTATE for unique_violation
        return ($e->errorInfo[0] ?? null) === '23505';
    }

    /**
     * Best-guess timezone for a country. Falls back to Europe/Paris
     * for unsupported countries — the owner can change it later
     * from /establishments.
     */
    private static function defaultTimezoneFor(string $countryCode): string
    {
        return match (strtoupper($countryCode)) {
            'FR', 'ES', 'DE', 'IT', 'PT', 'NL', 'BE', 'CH', 'LU', 'AT', 'GR', 'IE', 'PL' => 'Europe/Paris',
            'GB' => 'Europe/London',
            'US', 'CA' => 'America/New_York',
            'MA' => 'Africa/Casablanca',
            'TN' => 'Africa/Tunis',
            'SN', 'CI' => 'Africa/Abidjan',
            'DZ' => 'Africa/Algiers',
            default => 'Europe/Paris',
        };
    }

    /**
     * Best-guess hotel category from the trade name. Owner can
     * change it in /establishments.
     */
    private static function guessCategory(string $name): string
    {
        $needle = mb_strtolower($name);
        return match (true) {
            str_contains($needle, 'résidence') || str_contains($needle, 'residence') => 'RESIDENCE',
            str_contains($needle, 'aparthotel') || str_contains($needle, 'apart') => 'APARTHOTEL',
            str_contains($needle, 'spa') || str_contains($needle, 'relais') => 'RESORT',
            str_contains($needle, 'auberge') || str_contains($needle, 'auber') => 'INN',
            str_contains($needle, 'palace') => 'PALACE',
            default => 'HOTEL',
        };
    }
}
