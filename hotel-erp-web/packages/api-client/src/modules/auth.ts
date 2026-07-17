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

export class AuthClient {
  public constructor(private readonly http: HttpClient) {}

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

  /** GET /auth/me — current user (with roles + establishments when loaded). */
  public async me(): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>("/auth/me");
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

  /** DELETE /auth/mfa — disables MFA on the authenticated user. */
  public async mfaDisable(current_password: string): Promise<ApiResponse<{ mfa_enabled: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ mfa_enabled: boolean }>>("/auth/mfa", {
      method: "DELETE",
      body: JSON.stringify({ current_password }),
    });
  }

  /** POST /auth/password/request-reset (public). */
  public async requestPasswordReset(email: string, locale?: string): Promise<ApiResponse<{ sent: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ sent: boolean }>>(
      "/auth/password/request-reset",
      { method: "POST", body: JSON.stringify({ email, locale }) },
    );
  }

  /** POST /auth/password/reset (public). */
  public async resetPassword(args: {
    email: string;
    token: string;
    new_password: string;
  }): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>("/auth/password/reset", {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  // ---- Users (admin) --------------------------------------------------

  public async listUsers(args?: ListUsersArgs): Promise<PaginatedResult<User>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<User>>(`/users${qs}`);
  }

  public async getMe(): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>("/users/me");
  }

  public async getUser(id: string): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>(`/users/${id}`);
  }

  public async createUser(input: CreateUserArgs): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>(`/users`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updateUser(id: string, input: UpdateUserArgs): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>(`/users/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async changePassword(id: string, args: ChangePasswordArgs): Promise<ApiResponse<{ message: string }>> {
    return this.http.fetchJson<ApiResponse<{ message: string }>>(`/users/${id}/password`, {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  public async deleteUser(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/users/${id}`, { method: "DELETE" });
  }

  // ---- Roles (Module 4 Admin & Sécurité) ------------------------------

  public async listRoles(): Promise<PaginatedResult<Role>> {
    return this.http.fetchJson<PaginatedResult<Role>>("/roles");
  }

  public async assignRole(
    userId: string,
    input: AssignRoleInput,
  ): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>(
      `/users/${userId}/roles`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async revokeRole(
    userId: string,
    userRoleId: string,
    reason?: string,
  ): Promise<ApiResponse<User>> {
    const body: RevokeRoleInput = { user_role_id: userRoleId, reason: reason ?? null };
    return this.http.fetchJson<ApiResponse<User>>(
      `/users/${userId}/roles/${userRoleId}`,
      { method: "DELETE", body: JSON.stringify(body) },
    );
  }

  // ---- Invitations (Module 4 onboarding) -------------------------------

  public async listInvitations(): Promise<PaginatedResult<Invitation>> {
    return this.http.fetchJson<PaginatedResult<Invitation>>("/invitations");
  }

  public async getInvitation(id: string): Promise<ApiResponse<Invitation>> {
    return this.http.fetchJson<ApiResponse<Invitation>>(`/invitations/${id}`);
  }

  public async inviteUser(
    input: CreateInvitationInput,
  ): Promise<ApiResponse<Invitation>> {
    return this.http.fetchJson<ApiResponse<Invitation>>(`/invitations`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async revokeInvitation(
    id: string,
    reason?: string,
  ): Promise<ApiResponse<{ revoked: boolean }>> {
    const body: RevokeInvitationInput = { reason: reason ?? null };
    return this.http.fetchJson<ApiResponse<{ revoked: boolean }>>(
      `/invitations/${id}`,
      { method: "DELETE", body: JSON.stringify(body) },
    );
  }

  // ---- Sessions (self) ------------------------------------------------

  public async listSessions(): Promise<PaginatedResult<Session>> {
    return this.http.fetchJson<PaginatedResult<Session>>(`/sessions`);
  }

  public async revokeSession(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/sessions/${id}`, { method: "DELETE" });
  }

  public async revokeOtherSessions(): Promise<ApiResponse<{ revoked_count: number }>> {
    return this.http.fetchJson<ApiResponse<{ revoked_count: number }>>(
      "/sessions/revoke-others",
      { method: "POST" },
    );
  }
}

export type { MfaChallengeRequired };
