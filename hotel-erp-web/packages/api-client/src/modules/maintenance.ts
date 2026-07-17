/**
 * Module 16 — Maintenance tickets.
 *
 * Endpoint mapping (see `hotel-erp-api/routes/api.php`):
 *   GET    /maintenance-tickets                  list
 *   POST   /maintenance-tickets                  open
 *   GET    /maintenance-tickets/{id}             show
 *   POST   /maintenance-tickets/{id}/start       OPEN → IN_PROGRESS
 *   POST   /maintenance-tickets/{id}/resolve     IN_PROGRESS → RESOLVED
 *   POST   /maintenance-tickets/{id}/cancel      * → CANCELLED
 *   POST   /maintenance-tickets/{id}/close       RESOLVED → CLOSED
 *
 * State machine: see {@see \App\Domain\Maintenance\Models\MaintenanceTicketStatus::canTransitionTo()}.
 *
 * `syncTickets` is left as `throw BackendEndpointNotImplementedError`
 * — PowerSync replay for Maintenance is deferred to Phase 1+ (see
 * `docs/modules/integration-matrix.md` Sprint 1+).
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

class BackendEndpointNotImplementedError extends Error {
  public constructor(message: string) {
    super(message);
    this.name = "BackendEndpointNotImplementedError";
  }
}

export { BackendEndpointNotImplementedError };

export class MaintenanceClient {
  public constructor(private readonly http: HttpClient) {}

  public async listTickets(
    args?: ListMaintenanceTicketsArgs,
  ): Promise<PaginatedResult<MaintenanceTicket>> {
    return this.http.fetchJson<PaginatedResult<MaintenanceTicket>>(
      `/maintenance-tickets`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async getTicket(id: string): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/maintenance-tickets/${id}`,
    );
  }

  public async openTicket(
    input: OpenMaintenanceTicketInput,
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/maintenance-tickets`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async startTicket(id: string): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/maintenance-tickets/${id}/start`,
      { method: "POST" },
    );
  }

  public async resolveTicket(
    id: string,
    input: { resolution_note?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/maintenance-tickets/${id}/resolve`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async cancelTicket(
    id: string,
    input: { reason?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/maintenance-tickets/${id}/cancel`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async closeTicket(
    id: string,
    input: CloseMaintenanceTicketInput = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/maintenance-tickets/${id}/close`,
      {
        method: "POST",
        body: JSON.stringify(input),
      },
    );
  }

  /**
   * Bulk upsert for PowerSync offline replay.
   * ❌ BACKEND NOT EXPOSED — sync replay deferred to Module 16 Phase 1+.
   */
  public async syncTickets(_payload: {
    tickets: unknown[];
    terminal_id?: string | null;
  }): Promise<unknown> {
    throw new BackendEndpointNotImplementedError(
      "POST /sync/maintenance-tickets not exposed yet (PowerSync replay deferred).",
    );
  }
}
