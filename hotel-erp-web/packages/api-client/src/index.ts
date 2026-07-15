/**
 * Hotel ERP API client.
 *
 * This package is the single TypeScript surface for the API. After
 * the Laravel API is running, run `pnpm gen` to regenerate the
 * OpenAPI-derived types from `storage/api-docs/openapi.json`.
 *
 * Until generation is wired, the client falls back to hand-written
 * fetches typed against `@hotel-erp/domain-types`.
 */

import type {
  ApiResponse,
  AssignRoomInput,
  AuthSession,
  Brand,
  CancelSubscriptionInput,
  ChangePlanInput,
  CreateBrandInput,
  CreateDepartmentInput,
  CreateDocumentSequenceInput,
  CreateEstablishmentInput,
  CreateGroupInput,
  CreatePaymentMethodInput,
  CreatePolicyInput,
  CreateRoomCategoryInput,
  CreateRoomInput,
  CreateSubscriptionInput,
  CurrentSubscription,
  Department,
  DocumentSequence,
  Establishment,
  Group,
  MfaRecoveryCodesResponse,
  MfaSetupResponse,
  PaginatedResult,
  PaymentMethod,
  Policy,
  PolicyType,
  RegisterTerminalInput,
  Room,
  RoomCategory,
  RoomRackResponse,
  RoomStatus,
  SubscriptionPlan,
  Terminal,
  UpdateDocumentSequenceInput,
  UpdateEstablishmentInput,
  UpdatePaymentMethodInput,
  UpdatePolicyInput,
  UpdateRoomCategoryInput,
  UpdateRoomInput,
  User,
} from "@hotel-erp/domain-types";

const API_BASE = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export class ApiError extends Error {
  readonly status: number;
  readonly body: unknown;
  readonly code: string | undefined;
  readonly requestId: string | undefined;
  readonly field: string | undefined;

  constructor(status: number, body: unknown) {
    const first = (body as { errors?: Array<{ code: string; message: string; field?: string }> } | null)
      ?.errors?.[0];
    super(first?.message ?? `API error ${status}`);
    this.name = "ApiError";
    this.status = status;
    this.body = body;
    this.code = first?.code;
    this.field = first?.field;
    this.requestId = (body as { meta?: { request_id?: string } } | null)?.meta?.request_id;
  }
}

export class HotelErpClient {
  constructor(
    private readonly token: string | null = null,
    private readonly locale: string = "fr",
  ) {}

  private async fetch<T>(path: string, init: RequestInit = {}): Promise<T> {
    const res = await fetch(`${API_BASE}${path}`, {
      ...init,
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "Accept-Language": this.locale,
        ...(this.token ? { Authorization: `Bearer ${this.token}` } : {}),
        ...(init.headers ?? {}),
      },
    });
    if (!res.ok) {
      const body = await res.json().catch(() => null);
      throw new ApiError(res.status, body);
    }
    return res.json() as Promise<T>;
  }

  // ---- Auth ----------------------------------------------------------------
  /**
   * Login. May return either an authenticated session (200) or an MFA
   * challenge (202). The HTTP status is preserved by throwing
   * `ApiError(202, body)`; the caller must inspect `ApiError.status`
   * to branch.
   */
  async login(email: string, password: string, mfaCode?: string): Promise<ApiResponse<AuthSession>> {
    return this.fetch<ApiResponse<AuthSession>>("/auth/login", {
      method: "POST",
      body: JSON.stringify({ email, password, mfa_code: mfaCode }),
    });
  }
  /** MFA challenge — exchanges a challenge_token + TOTP code for a session. */
  async mfaChallenge(challengeToken: string, code: string) {
    return this.fetch<ApiResponse<AuthSession>>("/auth/mfa/challenge", {
      method: "POST",
      body: JSON.stringify({ challenge_token: challengeToken, code }),
    });
  }
  async mfaEnable() {
    return this.fetch<ApiResponse<MfaSetupResponse>>("/auth/mfa/enable", { method: "POST" });
  }
  async mfaVerifySetup(secret: string, code: string) {
    return this.fetch<ApiResponse<MfaRecoveryCodesResponse>>("/auth/mfa/verify-setup", {
      method: "POST",
      body: JSON.stringify({ secret, code }),
    });
  }
  async mfaDisable(code: string) {
    return this.fetch<ApiResponse<{ message: string }>>("/auth/mfa", {
      method: "DELETE",
      body: JSON.stringify({ code }),
    });
  }
  async me() {
    return this.fetch<ApiResponse<User>>("/auth/me");
  }
  async logout() {
    return this.fetch<ApiResponse<{ message: string }>>("/auth/logout", { method: "POST" });
  }

  // ---- Groups --------------------------------------------------------------
  async listGroups(params?: { status?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Group>>(`/groups${q ? "?" + q : ""}`);
  }
  async getGroup(id: string) {
    return this.fetch<ApiResponse<Group>>(`/groups/${id}`);
  }
  async createGroup(payload: CreateGroupInput) {
    return this.fetch<ApiResponse<Group>>(`/groups`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updateGroup(id: string, payload: Partial<CreateGroupInput>) {
    return this.fetch<ApiResponse<Group>>(`/groups/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteGroup(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/groups/${id}`, { method: "DELETE" });
  }

  // ---- Brands --------------------------------------------------------------
  async listBrands(params?: { group_id?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Brand>>(`/brands${q ? "?" + q : ""}`);
  }
  async getBrand(id: string) {
    return this.fetch<ApiResponse<Brand>>(`/brands/${id}`);
  }
  async createBrand(payload: CreateBrandInput) {
    return this.fetch<ApiResponse<Brand>>(`/brands`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updateBrand(id: string, payload: Partial<CreateBrandInput>) {
    return this.fetch<ApiResponse<Brand>>(`/brands/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteBrand(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/brands/${id}`, { method: "DELETE" });
  }

  // ---- Establishments ------------------------------------------------------
  async listEstablishments(params?: {
    group_id?: string;
    brand_id?: string;
    status?: Establishment["status"];
    search?: string;
    page?: number;
    per_page?: number;
  }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Establishment>>(`/establishments${q ? "?" + q : ""}`);
  }
  async getEstablishment(id: string) {
    return this.fetch<ApiResponse<Establishment>>(`/establishments/${id}`);
  }
  async createEstablishment(payload: CreateEstablishmentInput) {
    return this.fetch<ApiResponse<Establishment>>(`/establishments`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updateEstablishment(id: string, payload: UpdateEstablishmentInput) {
    return this.fetch<ApiResponse<Establishment>>(`/establishments/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteEstablishment(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/establishments/${id}`, { method: "DELETE" });
  }
  async activateEstablishment(id: string) {
    return this.fetch<ApiResponse<Establishment>>(`/establishments/${id}/activate`, {
      method: "POST",
    });
  }
  async pauseEstablishment(id: string) {
    return this.fetch<ApiResponse<Establishment>>(`/establishments/${id}/pause`, {
      method: "POST",
    });
  }
  async archiveEstablishment(id: string) {
    return this.fetch<ApiResponse<Establishment>>(`/establishments/${id}/archive`, {
      method: "POST",
    });
  }

  // ---- Departments ---------------------------------------------------------
  async listDepartments(params?: { establishment_id?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Department>>(`/departments${q ? "?" + q : ""}`);
  }
  async getDepartment(id: string) {
    return this.fetch<ApiResponse<Department>>(`/departments/${id}`);
  }
  async createDepartment(payload: CreateDepartmentInput) {
    return this.fetch<ApiResponse<Department>>(`/departments`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updateDepartment(id: string, payload: Partial<CreateDepartmentInput>) {
    return this.fetch<ApiResponse<Department>>(`/departments/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteDepartment(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/departments/${id}`, { method: "DELETE" });
  }

  // ---- Terminals -----------------------------------------------------------
  async listTerminals(params?: { establishment_id?: string; status?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Terminal>>(`/terminals${q ? "?" + q : ""}`);
  }
  async getTerminal(id: string) {
    return this.fetch<ApiResponse<Terminal>>(`/terminals/${id}`);
  }
  async registerTerminal(payload: RegisterTerminalInput) {
    return this.fetch<ApiResponse<Terminal>>(`/terminals`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async revokeTerminal(terminalId: string, reason: string) {
    return this.fetch<ApiResponse<Terminal>>(`/terminals/${terminalId}/revoke`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  async decommissionTerminal(terminalId: string, reason: string) {
    return this.fetch<ApiResponse<Terminal>>(`/terminals/${terminalId}/decommission`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- PowerSync -----------------------------------------------------------
  async issuePowerSyncToken() {
    return this.fetch<ApiResponse<{ token: string; expires_at: string; powersync_url: string }>>(
      "/sync/token",
      { method: "POST" },
    );
  }

  // ---- Rooms ---------------------------------------------------------------
  async listRooms(params?: {
    establishment_id?: string;
    status?: RoomStatus;
    room_type_id?: string;
    floor?: number;
    is_assignable?: boolean;
    search?: string;
  }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Room>>(`/rooms${q ? "?" + q : ""}`);
  }
  async getRoom(id: string) {
    return this.fetch<ApiResponse<Room>>(`/rooms/${id}`);
  }
  async createRoom(payload: CreateRoomInput) {
    return this.fetch<ApiResponse<Room>>(`/rooms`, { method: "POST", body: JSON.stringify(payload) });
  }
  async updateRoom(id: string, payload: UpdateRoomInput) {
    return this.fetch<ApiResponse<Room>>(`/rooms/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteRoom(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/rooms/${id}`, { method: "DELETE" });
  }
  async assignRoom(id: string, payload: AssignRoomInput) {
    return this.fetch<ApiResponse<Room>>(`/rooms/${id}/assign`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async setRoomStatus(id: string, status: RoomStatus, reason?: string) {
    return this.fetch<ApiResponse<Room>>(`/rooms/${id}/status`, {
      method: "POST",
      body: JSON.stringify({ status, reason }),
    });
  }
  async markHousekeepingDone(id: string) {
    return this.fetch<ApiResponse<Room>>(`/rooms/${id}/housekeeping/done`, { method: "POST" });
  }
  async getRoomsRack(params: { establishment_id: string; date?: string; floor?: number }) {
    const q = new URLSearchParams(
      Object.fromEntries(
        Object.entries(params).map(([k, v]) => [k, v == null ? "" : String(v)]),
      ),
    ).toString();
    return this.fetch<RoomRackResponse>(`/rooms-rack${q ? "?" + q : ""}`);
  }

  // ---- Room Categories -----------------------------------------------------
  async listRoomCategories(params: { establishment_id: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<RoomCategory>>(`/room-categories${q ? "?" + q : ""}`);
  }
  async getRoomCategory(id: string) {
    return this.fetch<ApiResponse<RoomCategory>>(`/room-categories/${id}`);
  }
  async createRoomCategory(payload: CreateRoomCategoryInput) {
    return this.fetch<ApiResponse<RoomCategory>>(`/room-categories`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updateRoomCategory(id: string, payload: UpdateRoomCategoryInput) {
    return this.fetch<ApiResponse<RoomCategory>>(`/room-categories/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteRoomCategory(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/room-categories/${id}`, { method: "DELETE" });
  }

  // ---- Configuration: Policies ---------------------------------------------
  async listPolicies(params: { type?: PolicyType; establishment_id?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<Policy>>(`/configuration/policies${q ? "?" + q : ""}`);
  }
  async getPolicy(id: string) {
    return this.fetch<ApiResponse<Policy>>(`/configuration/policies/${id}`);
  }
  async createPolicy(type: PolicyType, payload: Omit<CreatePolicyInput, "type">) {
    return this.fetch<ApiResponse<Policy>>(`/configuration/policies/${type}`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updatePolicy(type: PolicyType, id: string, payload: UpdatePolicyInput) {
    return this.fetch<ApiResponse<Policy>>(`/configuration/policies/${type}/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deletePolicy(type: PolicyType, id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/configuration/policies/${type}/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Configuration: Document Sequences ------------------------------------
  async listDocumentSequences(params: { establishment_id?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<DocumentSequence>>(
      `/configuration/document-sequences${q ? "?" + q : ""}`,
    );
  }
  async createDocumentSequence(payload: CreateDocumentSequenceInput) {
    return this.fetch<ApiResponse<DocumentSequence>>(`/configuration/document-sequences`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updateDocumentSequence(id: string, payload: UpdateDocumentSequenceInput) {
    return this.fetch<ApiResponse<DocumentSequence>>(`/configuration/document-sequences/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deleteDocumentSequence(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/configuration/document-sequences/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Configuration: Payment Methods --------------------------------------
  async listPaymentMethods(params: { establishment_id?: string }) {
    const q = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetch<PaginatedResult<PaymentMethod>>(
      `/configuration/payment-methods${q ? "?" + q : ""}`,
    );
  }
  async createPaymentMethod(payload: CreatePaymentMethodInput) {
    return this.fetch<ApiResponse<PaymentMethod>>(`/configuration/payment-methods`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async updatePaymentMethod(id: string, payload: UpdatePaymentMethodInput) {
    return this.fetch<ApiResponse<PaymentMethod>>(`/configuration/payment-methods/${id}`, {
      method: "PATCH",
      body: JSON.stringify(payload),
    });
  }
  async deletePaymentMethod(id: string) {
    return this.fetch<ApiResponse<{ id: string }>>(`/configuration/payment-methods/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Subscription --------------------------------------------------------
  async listSubscriptionPlans() {
    return this.fetch<PaginatedResult<SubscriptionPlan>>(`/subscription/plans`);
  }
  async getCurrentSubscription() {
    return this.fetch<ApiResponse<CurrentSubscription | null>>(`/subscription`);
  }
  async subscribe(payload: CreateSubscriptionInput) {
    return this.fetch<ApiResponse<CurrentSubscription>>(`/subscription/subscribe`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async changePlan(payload: ChangePlanInput) {
    return this.fetch<ApiResponse<CurrentSubscription>>(`/subscription/change-plan`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
  async cancelSubscription(payload: CancelSubscriptionInput) {
    return this.fetch<ApiResponse<CurrentSubscription>>(`/subscription/cancel`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
}

// Re-export envelope types for downstream consumers
export type { ApiResponse, ApiErrorResponse, ApiErrorItem, ApiMeta } from "@hotel-erp/domain-types";
export type { PaginatedResult } from "@hotel-erp/domain-types";
