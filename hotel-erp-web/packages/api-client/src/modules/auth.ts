/**
 * Module 4 — Identity (auth, MFA, users, sessions).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AuthSession,
  MfaRecoveryCodesResponse,
  MfaSetupResponse,
  PaginatedResult,
  User,
} from "@hotel-erp/domain-types";

export interface LoginArgs {
  email: string;
  password: string;
  mfa_code?: string;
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
  /** Platform-admin only. Establishments are managed via `user_establishment`. */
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

  public async login(args: LoginArgs): Promise<ApiResponse<AuthSession>> {
    return this.http.fetchJson<ApiResponse<AuthSession>>("/auth/login", {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  public async mfaChallenge(challenge_token: string, code: string): Promise<ApiResponse<AuthSession>> {
    return this.http.fetchJson<ApiResponse<AuthSession>>("/auth/mfa/challenge", {
      method: "POST",
      body: JSON.stringify({ challenge_token, code }),
    });
  }

  public async mfaEnable(): Promise<ApiResponse<MfaSetupResponse>> {
    return this.http.fetchJson<ApiResponse<MfaSetupResponse>>("/auth/mfa/enable", {
      method: "POST",
    });
  }

  public async mfaVerifySetup(secret: string, code: string): Promise<ApiResponse<MfaRecoveryCodesResponse>> {
    return this.http.fetchJson<ApiResponse<MfaRecoveryCodesResponse>>("/auth/mfa/verify-setup", {
      method: "POST",
      body: JSON.stringify({ secret, code }),
    });
  }

  public async mfaDisable(code: string): Promise<ApiResponse<{ message: string }>> {
    return this.http.fetchJson<ApiResponse<{ message: string }>>("/auth/mfa", {
      method: "DELETE",
      body: JSON.stringify({ code }),
    });
  }

  public async me(): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>("/auth/me");
  }

  public async logout(): Promise<ApiResponse<{ message: string }>> {
    return this.http.fetchJson<ApiResponse<{ message: string }>>("/auth/logout", {
      method: "POST",
    });
  }

  public async refresh(): Promise<ApiResponse<AuthSession>> {
    return this.http.fetchJson<ApiResponse<AuthSession>>("/auth/refresh", {
      method: "POST",
    });
  }

  // ---- Users (admin) ------------------------------------------------------
  public async listUsers(args?: ListUsersArgs): Promise<PaginatedResult<User>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<User>>(`/users${qs}`);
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

  public async deleteUser(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/users/${id}`, { method: "DELETE" });
  }
}
