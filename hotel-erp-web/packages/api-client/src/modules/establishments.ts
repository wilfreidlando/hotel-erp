/**
 * Module 1 — Establishment hierarchy (groups, brands, establishments, departments, terminals).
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
  Group,
  PaginatedResult,
  RegisterTerminalInput,
  Terminal,
  UpdateEstablishmentInput,
} from "@hotel-erp/domain-types";

export interface ListGroupsArgs {
  status?: string;
  page?: number;
  per_page?: number;
}

export interface ListBrandsArgs {
  group_id?: string;
  page?: number;
  per_page?: number;
}

export interface ListEstablishmentsArgs {
  group_id?: string;
  brand_id?: string;
  status?: Establishment["status"];
  search?: string;
  page?: number;
  per_page?: number;
}

export interface ListDepartmentsArgs {
  establishment_id?: string;
  page?: number;
  per_page?: number;
}

export interface ListTerminalsArgs {
  establishment_id?: string;
  status?: string;
  page?: number;
  per_page?: number;
}

export class EstablishmentsClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Groups ------------------------------------------------------------
  public async listGroups(args?: ListGroupsArgs): Promise<PaginatedResult<Group>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Group>>(`/groups${qs}`);
  }
  public async getGroup(id: string): Promise<ApiResponse<Group>> {
    return this.http.fetchJson<ApiResponse<Group>>(`/groups/${id}`);
  }
  public async createGroup(input: CreateGroupInput): Promise<ApiResponse<Group>> {
    return this.http.fetchJson<ApiResponse<Group>>(`/groups`, { method: "POST", body: JSON.stringify(input) });
  }
  public async updateGroup(id: string, input: Partial<CreateGroupInput>): Promise<ApiResponse<Group>> {
    return this.http.fetchJson<ApiResponse<Group>>(`/groups/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteGroup(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/groups/${id}`, { method: "DELETE" });
  }

  // ---- Brands ------------------------------------------------------------
  public async listBrands(args?: ListBrandsArgs): Promise<PaginatedResult<Brand>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Brand>>(`/brands${qs}`);
  }
  public async getBrand(id: string): Promise<ApiResponse<Brand>> {
    return this.http.fetchJson<ApiResponse<Brand>>(`/brands/${id}`);
  }
  public async createBrand(input: CreateBrandInput): Promise<ApiResponse<Brand>> {
    return this.http.fetchJson<ApiResponse<Brand>>(`/brands`, { method: "POST", body: JSON.stringify(input) });
  }
  public async updateBrand(id: string, input: Partial<CreateBrandInput>): Promise<ApiResponse<Brand>> {
    return this.http.fetchJson<ApiResponse<Brand>>(`/brands/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteBrand(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/brands/${id}`, { method: "DELETE" });
  }

  // ---- Establishments ----------------------------------------------------
  public async listEstablishments(args?: ListEstablishmentsArgs): Promise<PaginatedResult<Establishment>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Establishment>>(`/establishments${qs}`);
  }
  public async getEstablishment(id: string): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}`);
  }
  public async createEstablishment(input: CreateEstablishmentInput): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateEstablishment(
    id: string,
    input: UpdateEstablishmentInput,
  ): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteEstablishment(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/establishments/${id}`, {
      method: "DELETE",
    });
  }
  public async activateEstablishment(id: string): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}/activate`, {
      method: "POST",
    });
  }
  public async pauseEstablishment(id: string): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}/pause`, {
      method: "POST",
    });
  }
  public async archiveEstablishment(id: string): Promise<ApiResponse<Establishment>> {
    return this.http.fetchJson<ApiResponse<Establishment>>(`/establishments/${id}/archive`, {
      method: "POST",
    });
  }

  // ---- Departments -------------------------------------------------------
  public async listDepartments(args?: ListDepartmentsArgs): Promise<PaginatedResult<Department>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Department>>(`/departments${qs}`);
  }
  public async getDepartment(id: string): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(`/departments/${id}`);
  }
  public async createDepartment(input: CreateDepartmentInput): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(`/departments`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateDepartment(
    id: string,
    input: Partial<CreateDepartmentInput>,
  ): Promise<ApiResponse<Department>> {
    return this.http.fetchJson<ApiResponse<Department>>(`/departments/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteDepartment(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/departments/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Terminals ---------------------------------------------------------
  public async listTerminals(args?: ListTerminalsArgs): Promise<PaginatedResult<Terminal>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Terminal>>(`/terminals${qs}`);
  }
  public async getTerminal(id: string): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals/${id}`);
  }
  public async registerTerminal(input: RegisterTerminalInput): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async revokeTerminal(terminalId: string, reason: string): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals/${terminalId}/revoke`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async decommissionTerminal(
    terminalId: string,
    reason: string,
  ): Promise<ApiResponse<Terminal>> {
    return this.http.fetchJson<ApiResponse<Terminal>>(`/terminals/${terminalId}/decommission`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async issuePowerSyncToken(terminalId: string): Promise<ApiResponse<CreateTerminalInput>> {
    return this.http.fetchJson<ApiResponse<CreateTerminalInput>>(`/terminals/${terminalId}/issue-token`, {
      method: "POST",
    });
  }
}
