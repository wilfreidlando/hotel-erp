/**
 * Module 4 — Identity (auth, MFA, users, sessions).
 *
 * Mirrors `hotel-erp-api/routes/api.php` lines 346-363 + Identity section.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AssignRoleInput,
  CreateInvitationInput,
  Invitation,
  LoginResponse,
  MfaChallengeRequired,
  MfaRecoveryCodesResponse,
  MfaSetupResponse,
  PaginatedResult,
  RevokeInvitationInput,
  RevokeRoleInput,
  Role,
  Session,
  User,
} from "@hotel-erp/domain-types";

export interface LoginArgs {
  email: string;
  password: string;
  /** Locale override (defaults to "fr"). */
  locale?: string;
}

export interface MfaChallengeArgs {
  challenge_token: string;
  code: string;
}

export interface ListUsersArgs {
  page?: number;
  per_page?: number;
  search?: string;
  role?: string;
}

export interface CreateUserArgs {
  email: string;
  name: string;
  locale?: string;
  password?: string;
}

export interface UpdateUserArgs {
  name?: string;
  locale?: string;
}

export interface ChangePasswordArgs {
  current_password: string;
  new_password: string;
}

/** Self-service signup payload (POST /auth/signup). */
export interface SignupArgs {
  email: string;
  password: string;
  name: string;
  hotel_name: string;
  country_code: string;
  currency?: string | null;
  plan_code: "starter" | "professional" | "enterprise";
  locale?: string | null;
}

export interface SignupTenant {
  group_id: string;
  establishment_id: string;
  subscription_id: string;
  plan_code: string | null;
  trial_ends_at: string | null;
}

/** Response shape of POST /auth/signup (same envelope as /auth/login). */
export interface SignupResult {
  user: User;
  token: string;
  session?: Session;
  tenant: SignupTenant;
}

export class AuthClient {
  public constructor(private readonly http: HttpClient) {}

  /**
   * POST /auth/signup — public, rate-limited self-service tenant
   * provisioning (Sprint 6B-1).
   *
   * On success returns the same envelope as `/auth/login` plus a
   * `meta.tenant` block carrying the new Group, Establishment,
   * Subscription and trial end date. The client uses this to
   * persist the session (skipping a follow-up login) and to
   * redirect to the onboarding wizard.
   *
   * Failure modes (translated to the standard error envelope):
   *   - 409 SIGNUP_EMAIL_TAKEN    — the email is already in use
   *   - 422 SIGNUP_PLAN_INVALID   — the plan code doesn't exist or
   *                                  is not public / not active
   *   - 422 VALIDATION_FAILED     — any field-level error
   *   - 429 RATE_LIMIT_EXCEEDED   — too many attempts from this IP
   */
  public async signup(args: SignupArgs): Promise<SignupResult> {
    const payload = {
      email: args.email,
      password: args.password,
      name: args.name,
      hotel_name: args.hotel_name,
      country_code: args.country_code,
      currency: args.currency ?? null,
      plan_code: args.plan_code,
      locale: args.locale ?? null,
    };
    type RawResponse = ApiResponse<User> & {
      meta?: {
        token?: string;
        session?: Session;
        tenant?: SignupTenant;
      };
    };
    const res = await this.http.fetchJson<RawResponse>("/auth/signup", {
      method: "POST",
      body: JSON.stringify(payload),
    });
    const meta = res.meta ?? {};
    if (typeof meta.token !== "string" || typeof meta.tenant !== "object") {
      throw new Error("Réponse signup inattendue — token ou tenant manquant.");
    }
    return {
      user: res.data,
      token: meta.token,
      session: meta.session,
      tenant: meta.tenant,
    };
  }

  /**
   * POST /auth/login.
   * The backend returns a 200 with `{ data: User, meta: { token, session } }`
   * on success, or a 202 with `{ data: { mfa_required: true, challenge_token, expires_in } }`
   * when MFA is required. Callers must inspect `response.status` (via the
   * `ApiError.status === 202` branch) to detect the MFA challenge.
   */
  public async login(args: LoginArgs): Promise<LoginResponse> {
    return this.http.fetchJson<LoginResponse>("/auth/login", {
      method: "POST",
      body: JSON.stringify({ email: args.email, password: args.password, locale: args.locale }),
    });
  }

  /** POST /auth/mfa/challenge — completes the MFA login flow. */
  public async mfaChallenge(args: MfaChallengeArgs): Promise<LoginResponse> {
    return this.http.fetchJson<LoginResponse>("/auth/mfa/challenge", {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  /** POST /auth/refresh — rotates the bearer token. */
  public async refresh(deviceName?: string): Promise<LoginResponse> {
    return this.http.fetchJson<LoginResponse>("/auth/refresh", {
      method: "POST",
      body: JSON.stringify({ device_name: deviceName }),
    });
  }

  /** POST /auth/logout — revokes the current access token. */
  public async logout(): Promise<ApiResponse<{ revoked: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ revoked: boolean }>>("/auth/logout", {
      method: "POST",
    });
  }

  /**
   * GET /establishment/auth/me — current user (with roles + permissions).
   * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
   * réponse retourne `permissions[]`, `scope` et `perimeter_id`
   * en plus du `UserResource` standard. Le front les hydrate dans
   * `Session.permissions` / `Session.scope` pour le hook
   * `usePermission()` et le composant `<Permission>` (règle U15).
   */
  public async me(): Promise<ApiResponse<User & {
    permissions: string[];
    scope: import("@hotel-erp/auth").SessionScope;
    perimeter_id: string | null;
  }>> {
    return this.http.fetchJson("/establishment/auth/me");
  }

  /** POST /auth/mfa/enable — returns the TOTP secret + otpauth URL. */
  public async mfaEnable(current_password: string): Promise<ApiResponse<MfaSetupResponse>> {
    return this.http.fetchJson<ApiResponse<MfaSetupResponse>>("/auth/mfa/enable", {
      method: "POST",
      body: JSON.stringify({ current_password }),
    });
  }

  /** POST /auth/mfa/verify-setup — confirms a fresh TOTP code. */
  public async mfaVerifySetup(code: string): Promise<ApiResponse<{ mfa_enabled: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ mfa_enabled: boolean }>>(
      "/auth/mfa/verify-setup",
      { method: "POST", body: JSON.stringify({ code }) },
    );
  }

  /** DELETE /auth/mfa — disable MFA on the current user. */
  public async mfaDisable(currentPassword: string): Promise<ApiResponse<{ mfa_enabled: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ mfa_enabled: boolean }>>(
      "/auth/mfa",
      { method: "DELETE", body: JSON.stringify({ current_password: currentPassword }) },
    );
  }
}
