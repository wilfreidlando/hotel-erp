/**
 * Module 1 — Establishment hierarchy (groups, brands, establishments, departments, terminals).
 *
 * Mirrors `hotel-erp-api/routes/api.php` lines 49-114.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  Brand,
  CreateBrandInput,
  CreateDepartmentInput,
  CreateEstablishmentInput,
  CreateGroupInput,
  CreateTerminalInput,
  Department,
  Establishment,
  EstablishmentStatus,
  Group,
  PaginatedResult,
  RegisterTerminalInput,
  Terminal,
  UpdateEstablishmentInput,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListGroupsArgs {
  status?: string;
  page?: number;
  per_page?: number;
}

export interface ListBrandsArgs {
  group_id?: UUID;
  page?: number;
  per_page?: number;
}

export interface ListEstablishmentsArgs {
  group_id?: UUID;
  brand_id?: UUID;
  status?: EstablishmentStatus;
  search?: string;
  country_code?: string;
  page?: number;
  per_page?: number;
}

export interface ListDepartmentsArgs {
  establishment_id?: UUID;
  page?: number;
  per_page?: number;
}

export interface ListTerminalsArgs {
  establishment_id?: UUID;
  status?: string;
  page?: number;
  per_page?: number;
}

/** GET /terminals/{id}/state — snapshot temps réel affiché par la réception. */
export interface TerminalStateDTO {
  data: {
    terminal: {
      id: string;
      name: string;
      type: string;
      is_online: boolean;
      last_seen_at: string | null;
    };
    establishment: {
      id: string;
      room_count: number;
      rooms_by_status: Record<string, number>;
    };
    today: {
      date: string;
      arrivals: TerminalArrivalDTO[];
      departures: TerminalArrivalDTO[];
      arrivals_count: number;
      departures_count: number;
    };
    in_house: number;
  };
}

export interface TerminalArrivalDTO {
  id: string;
  reference: string;
  guest_name: string;
  check_in_date: string;
  status: string;
  nights: number;
  vip: boolean;
}

/** Payload for POST /establishments/add-hotel (Sprint 6B-1.1). */
export interface AddHotelToGroupArgs {
  group_id: UUID;
  name: string;
  legal_name?: string | null;
  tax_id?: string | null;
  country_code: string;
  currency: string;
  timezone?: string | null;
  star_rating?: number | null;
  category?: string | null;
  brand_id?: UUID | null;
  address?: Record<string, unknown> | null;
  coordinates?: Record<string, unknown> | null;
  check_in_time?: string | null;
  check_out_time?: string | null;
  settings?: Record<string, unknown> | null;
  plan_code?: "starter" | "professional" | "enterprise" | null;
}

export interface AddHotelToGroupResult {
  establishment: Establishment;
  subscription: {
    id: UUID;
    status: "trialing" | "active" | "suspended" | "cancelled" | "expired";
    trial_ends_at: string | null;
    current_period_ends_at: string | null;
  };
  plan: {
    id: UUID;
    code: string;
    name: string;
    trial_days: number;
    included_establishments: number;
  };
}

export class EstablishmentsClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Groups ------------------------------------------------------------
  public async listGroups(args?: ListGroupsArgs): Promise<PaginatedResult<Group>> {
    return this.http.fetchJson<PaginatedResult<Group>>("/groups", {}, { params: args as Record<string, unknown> });
  }
  public async getGroup(id: UUID): Promise<ApiResponse<Group>> {
    return this.http.fetchJson<ApiResponse<Group>>(`/groups/${id}`);
  }

  public async createGroup(input: CreateGroupInput): Promise<ApiResponse<Group>> {
    return this.http.fetchJson<ApiResponse<Group>>(`/groups`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateGroup(id: UUID, input: Partial<CreateGroupInput>): Promise<ApiResponse<Group>> {
    return this.http.fetchJson<ApiResponse<Group>>(`/groups/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteGroup(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/groups/${id}`, { method: "DELETE" });
  }

  // ---- Brands ------------------------------------------------------------
  public async listBrands(args?: ListBrandsArgs): Promise<PaginatedResult<Brand>> {
    return this.http.fetchJson<PaginatedResult<Brand>>("/brands", {}, { params: args as Record<string, unknown> });
  }
  public async getBrand(id: UUID): Promise<ApiResponse<Brand>> {
    return this.http.fetchJson<ApiResponse<Brand>>(`/brands/${id}`);
  }
  public async createBrand(input: CreateBrandInput): Promise<ApiResponse<Brand>> {
    return this.http.fetchJson<ApiResponse<Brand>>(`/brands`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateBrand(id: UUID, input: Partial<CreateBrandInput>): Promise<ApiResponse<Brand>> {
    return this.http.fetchJson<ApiResponse<Brand>>(`/brands/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteBrand(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/brands/${id}`, { method: "DELETE" });
  }

  // ---- Establishments ----------------------------------------------------
  public async listEstablishments(args?: ListEstablishmentsArgs): Promise<PaginatedResult<Establishment>> {
    return this.http.fetchJson<PaginatedResult<Establishment>>("/establishments", {}, { params: args as Record<string, unknown> });
  }
  public async getEstablishment(id: UUID): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}`);
  }
  public async createEstablishment(input: CreateEstablishmentInput): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateEstablishment(
    id: UUID,
    input: UpdateEstablishmentInput,
  ): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteEstablishment(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishments/${id}`, { method: "DELETE" });
  }

  /**
   * POST /establishments/add-hotel — chain-friendly endpoint
   * (Sprint 6B-1.1). Adds a hotel to the caller's group and
   * auto-provisions a trial subscription in one shot.
   *
   * Returns the establishment, the new subscription and the
   * resolved plan in a single envelope. The client uses the
   * subscription's `trial_ends_at` to surface the trial duration
   * to the owner.
   */
  public async addHotelToGroup(
    input: AddHotelToGroupArgs,
  ): Promise<ApiResponse<AddHotelToGroupResult>> {
    return this.http.fetchJson<ApiResponse<AddHotelToGroupResult>>(
      "/establishments/add-hotel",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ---- Departments (nested alt path) -----------------------------------
  public async listEstablishmentDepartments(
    establishmentId: UUID,
    args?: ListDepartmentsArgs,
  ): Promise<PaginatedResult<Department>> {
    return this.http.fetchJson<PaginatedResult<Department>>(
      `/establishments/${establishmentId}/departments`,
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createEstablishmentDepartment(
    establishmentId: UUID,
    input: CreateDepartmentInput,
  ): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(
      `/establishments/${establishmentId}/departments`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ---- Departments (top-level) -----------------------------------------
  public async listDepartments(args?: ListDepartmentsArgs): Promise<PaginatedResult<Department>> {
    return this.http.fetchJson<PaginatedResult<Department>>("/departments", {}, { params: args as Record<string, unknown> });
  }
  public async getDepartment(id: UUID): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(`/departments/${id}`);
  }
  public async createDepartment(input: CreateDepartmentInput): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(`/departments`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateDepartment(id: UUID, input: Partial<CreateDepartmentInput>): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(`/departments/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteDepartment(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/departments/${id}`, { method: "DELETE" });
  }

  // ---- Terminals (nested under an establishment) -----------------------
  public async listEstablishmentTerminals(
    establishmentId: UUID,
    args?: ListTerminalsArgs,
  ): Promise<PaginatedResult<Terminal>> {
    return this.http.fetchJson<PaginatedResult<Terminal>>(
      `/establishments/${establishmentId}/terminals`,
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async registerEstablishmentTerminal(
    establishmentId: UUID,
    input: RegisterTerminalInput,
  ): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(
      `/establishments/${establishmentId}/terminals`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ---- Terminals (top-level) -------------------------------------------
  public async getTerminal(id: UUID): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals/${id}`);
  }
  public async getTerminalState(id: UUID): Promise<TerminalStateDTO> {
    return this.http.fetchJson<TerminalStateDTO>(`/terminals/${id}/state`);
  }
  public async revokeTerminal(id: UUID, reason?: string): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals/${id}/revoke`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async decommissionTerminal(id: UUID, reason?: string): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals/${id}/decommission`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async issueTerminalPowerSyncToken(id: UUID): Promise<ApiResponse<{
    token: string;
    expires_at: string;
    establishment_id: UUID;
    audience: string;
  }>> {
    return this.http.fetchJson<ApiResponse<{
      token: string;
      expires_at: string;
      establishment_id: UUID;
      audience: string;
    }>>(`/terminals/${id}/issue-token`, { method: "POST" });
  }
}
