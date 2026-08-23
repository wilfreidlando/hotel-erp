/**
 * Module 4 — Users, sessions, roles, invitations API.
 *
 * Mirrors `hotel-erp-api/routes/api.php` lines 333-363. Thin
 * typed wrapper around the four sub-resources of Module 4.
 *
 * The 4 sub-resources used to be lumped into the AuthClient but
 * the surface grew too large; this split keeps each client
 * focused on a single bounded context.
 */
import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AssignRoleInput,
  CreateInvitationInput,
  Invitation,
  PaginatedResult,
  RevokeInvitationInput,
  RevokeRoleInput,
  Role,
  Session,
  User,
  UUID,
} from "@hotel-erp/domain-types";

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

export class UsersClient {
  public constructor(private readonly http: HttpClient) {}

  // ─── /users ──────────────────────────────────────────────────────────────

  public async listUsers(args?: ListUsersArgs): Promise<PaginatedResult<User>> {
    return this.http.fetchJson<PaginatedResult<User>>(
      "/establishment/users",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async getMe(): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>("/auth/me");
  }

  public async getUser(id: UUID): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>(`/establishment/users/${id}`);
  }

  public async createUser(args: CreateUserArgs): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>("/establishment/users", {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  public async updateUser(
    id: UUID,
    args: UpdateUserArgs,
  ): Promise<ApiResponse<User>> {
    return this.http.fetchJson<ApiResponse<User>>(`/establishment/users/${id}`, {
      method: "PATCH",
      body: JSON.stringify(args),
    });
  }

  public async deleteUser(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/users/${id}`, { method: "DELETE" });
  }

  public async changePassword(
    id: UUID,
    args: ChangePasswordArgs,
  ): Promise<ApiResponse<{ changed: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ changed: boolean }>>(
      `/establishment/users/${id}/password`,
      { method: "POST", body: JSON.stringify(args) },
    );
  }

  // ─── /establishment/users/{id}/roles ─────────────────────────────────────

  public async listRoles(): Promise<PaginatedResult<Role>> {
    return this.http.fetchJson<PaginatedResult<Role>>("/establishment/roles");
  }

  public async assignRole(
    userId: UUID,
    input: AssignRoleInput,
  ): Promise<ApiResponse<{ user_role_id: string }>> {
    return this.http.fetchJson<ApiResponse<{ user_role_id: string }>>(
      `/establishment/users/${userId}/roles`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async revokeRole(
    userId: UUID,
    userRoleId: UUID,
    input: RevokeRoleInput = {},
  ): Promise<void> {
    await this.http.fetchJson<null>(
      `/establishment/users/${userId}/roles/${userRoleId}`,
      { method: "DELETE", body: JSON.stringify(input) },
    );
  }

  // ─── /establishment/invitations ──────────────────────────────────────────

  public async listInvitations(
    args?: { status?: string; establishment_id?: UUID },
  ): Promise<PaginatedResult<Invitation>> {
    return this.http.fetchJson<PaginatedResult<Invitation>>(
      "/establishment/invitations",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async inviteUser(
    input: CreateInvitationInput,
  ): Promise<ApiResponse<Invitation>> {
    return this.http.fetchJson<ApiResponse<Invitation>>("/establishment/invitations", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async revokeInvitation(
    id: UUID,
    input: RevokeInvitationInput = {},
  ): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/invitations/${id}`, {
      method: "DELETE",
      body: JSON.stringify(input),
    });
  }

  // ─── /establishment/sessions ──────────────────────────────────────────────

  public async listSessions(): Promise<PaginatedResult<Session>> {
    return this.http.fetchJson<PaginatedResult<Session>>("/establishment/sessions");
  }

  public async revokeSession(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/sessions/${id}`, { method: "DELETE" });
  }

  public async revokeOtherSessions(): Promise<ApiResponse<{ revoked: number }>> {
    return this.http.fetchJson<ApiResponse<{ revoked: number }>>(
      "/establishment/sessions/revoke-others",
      { method: "POST" },
    );
  }
}
