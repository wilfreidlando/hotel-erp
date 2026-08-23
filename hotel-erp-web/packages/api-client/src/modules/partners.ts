/**
 * Module 12 — Partenaires B2B (agences, tours-opérateurs, entreprises)
 * et leurs contrats de conditions négociées.
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Partner/`.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreatePartnerContractInput,
  CreatePartnerInput,
  PaginatedResult,
  Partner,
  PartnerContract,
  UpdatePartnerContractInput,
  UpdatePartnerInput,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListPartnersArgs {
  active_only?: boolean;
  page?: number;
  per_page?: number;
}

export class PartnersClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(args?: ListPartnersArgs): Promise<PaginatedResult<Partner>> {
    return this.http.fetchJson<PaginatedResult<Partner>>(
      "/establishment/partners",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async get(id: UUID): Promise<ApiResponse<Partner>> {
    return this.http.fetchJson<ApiResponse<Partner>>(`/establishment/partners/${id}`);
  }

  public async create(input: CreatePartnerInput): Promise<ApiResponse<Partner>> {
    return this.http.fetchJson<ApiResponse<Partner>>("/establishment/partners", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async update(id: UUID, input: UpdatePartnerInput): Promise<ApiResponse<Partner>> {
    return this.http.fetchJson<ApiResponse<Partner>>(`/establishment/partners/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async listContracts(partnerId: UUID): Promise<ApiResponse<PartnerContract[]>> {
    return this.http.fetchJson<ApiResponse<PartnerContract[]>>(
      `/establishment/partners/${partnerId}/contracts`,
    );
  }

  public async createContract(
    partnerId: UUID,
    input: CreatePartnerContractInput,
  ): Promise<ApiResponse<PartnerContract>> {
    return this.http.fetchJson<ApiResponse<PartnerContract>>(
      `/establishment/partners/${partnerId}/contracts`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateContract(
    partnerId: UUID,
    contractId: UUID,
    input: UpdatePartnerContractInput,
  ): Promise<ApiResponse<PartnerContract>> {
    return this.http.fetchJson<ApiResponse<PartnerContract>>(
      `/establishment/partners/${partnerId}/contracts/${contractId}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
}
