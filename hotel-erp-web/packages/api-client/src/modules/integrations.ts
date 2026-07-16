/**
 * Module 5 — Integrations (third-party connectors, credentials, webhooks, incidents).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateIntegrationInput,
  Integration,
  IntegrationIncident,
  PaginatedResult,
  UpdateIntegrationInput,
} from "@hotel-erp/domain-types";

export interface ListIntegrationsArgs {
  type?: string;
  status?: "active" | "inactive" | "failed";
  page?: number;
  per_page?: number;
}

export interface ListIncidentsArgs {
  integration_id: string;
  severity?: "info" | "warning" | "error" | "critical";
  page?: number;
  per_page?: number;
}

export class IntegrationsClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(args?: ListIntegrationsArgs): Promise<PaginatedResult<Integration>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Integration>>(`/integrations${qs}`);
  }

  public async get(id: string): Promise<ApiResponse<Integration>> {
    return this.http.fetchJson<ApiResponse<Integration>>(`/integrations/${id}`);
  }

  public async create(input: CreateIntegrationInput): Promise<ApiResponse<Integration>> {
    return this.http.fetchJson<ApiResponse<Integration>>(`/integrations`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async update(id: string, input: UpdateIntegrationInput): Promise<ApiResponse<Integration>> {
    return this.http.fetchJson<ApiResponse<Integration>>(`/integrations/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async delete(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/integrations/${id}`, {
      method: "DELETE",
    });
  }

  public async testConnection(id: string): Promise<ApiResponse<{ success: boolean; message: string }>> {
    return this.http.fetchJson<ApiResponse<{ success: boolean; message: string }>>(
      `/integrations/${id}/test`,
      { method: "POST" },
    );
  }

  public async listIncidents(args: ListIncidentsArgs): Promise<PaginatedResult<IntegrationIncident>> {
    const qs = `?${new URLSearchParams(args as unknown as Record<string, string>)}`;
    return this.http.fetchJson<PaginatedResult<IntegrationIncident>>(
      `/integrations/${args.integration_id}/incidents${qs}`,
    );
  }
}
