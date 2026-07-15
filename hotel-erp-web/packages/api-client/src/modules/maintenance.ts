/**
 * Module 16 — Maintenance tickets + offline sync (PowerSync).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CloseMaintenanceTicketInput,
  MaintenancePriority,
  MaintenanceTicket,
  MaintenanceTicketStatus,
  OpenMaintenanceTicketInput,
  PaginatedResult,
} from "@hotel-erp/domain-types";

export interface ListMaintenanceTicketsArgs {
  establishment_id?: string;
  room_id?: string;
  status?: MaintenanceTicketStatus;
  priority?: MaintenancePriority;
  page?: number;
  per_page?: number;
}

export class MaintenanceClient {
  public constructor(private readonly http: HttpClient) {}

  public async listTickets(args?: ListMaintenanceTicketsArgs): Promise<PaginatedResult<MaintenanceTicket>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<MaintenanceTicket>>(`/maintenance-tickets${qs}`);
  }

  public async getTicket(id: string): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets/${id}`);
  }

  public async openTicket(input: OpenMaintenanceTicketInput): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async startTicket(id: string): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets/${id}/start`, {
      method: "POST",
    });
  }

  public async resolveTicket(
    id: string,
    input: { resolution_note?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets/${id}/resolve`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async closeTicket(
    id: string,
    input: CloseMaintenanceTicketInput = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets/${id}/close`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async cancelTicket(
    id: string,
    input: { reason?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets/${id}/cancel`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  /** Offline replay — bulk upsert maintenance tickets (LWW). */
  public async syncTickets(payload: {
    tickets: unknown[];
    terminal_id?: string | null;
  }): Promise<unknown> {
    return this.http.fetchJson(`/sync/maintenance-tickets`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
}
