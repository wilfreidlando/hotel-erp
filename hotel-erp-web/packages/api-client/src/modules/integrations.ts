/**
 * Module 5 — Integrations (third-party connectors, credentials, webhooks, incidents).
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Integration/IntegrationController.php`
 * exposed at `/establishment/integrations` (see routes/api.php lines 178-193).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateIntegrationInput,
  IncidentSeverity,
  Integration,
  IntegrationIncident,
  IntegrationStatus,
  IntegrationType,
  PaginatedResult,
  UpdateIntegrationInput,
} from "@hotel-erp/domain-types";

export interface ListIntegrationsArgs {
  type?: IntegrationType;
  status?: IntegrationStatus;
  page?: number;
  per_page?: number;
}

export interface ListIncidentsArgs {
  integration_id: string;
  severity?: IncidentSeverity;
  page?: number;
  per_page?: number;
}

export class IntegrationsClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(args?: ListIntegrationsArgs): Promise<PaginatedResult<Integration>> {
    return this.http.fetchJson<PaginatedResult<Integration>>(
      `/establishment/integrations`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async get(id: string): Promise<ApiResponse<Integration>> {
    return this.http.fetchJson<ApiResponse<Integration>>(`/establishment/integrations/${id}`);
  }

  public async create(input: CreateIntegrationInput): Promise<ApiResponse<Integration>> {
    return this.http.fetchJson<ApiResponse<Integration>>(`/establishment/integrations`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async update(
    id: string,
    input: UpdateIntegrationInput,
  ): Promise<ApiResponse<Integration>> {
    return this.http.fetchJson<ApiResponse<Integration>>(`/establishment/integrations/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async delete(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/establishment/integrations/${id}`, {
      method: "DELETE",
    });
  }

  public async testConnection(
    id: string,
  ): Promise<ApiResponse<{ success: boolean; message: string }>> {
    return this.http.fetchJson<ApiResponse<{ success: boolean; message: string }>>(
      `/establishment/integrations/${id}/test`,
      { method: "POST" },
    );
  }

  public async listIncidents(
    args: ListIncidentsArgs,
  ): Promise<PaginatedResult<IntegrationIncident>> {
    const { integration_id, ...params } = args;
    return this.http.fetchJson<PaginatedResult<IntegrationIncident>>(
      `/establishment/integrations/${integration_id}/incidents`,
      {},
      { params: params as Record<string, unknown> },
    );
  }
}
