/**
 * Module 16 — Maintenance tickets.
 *
 * Endpoint mapping (see `hotel-erp-api/routes/api.php` lines 280-286):
 *   GET    /maintenance-tickets          ✅ list
 *   POST   /maintenance-tickets          ✅ open
 *   GET    /maintenance-tickets/{id}     ✅ show
 *   POST   /maintenance-tickets/{id}/close ✅ close (resolution_note)
 *   POST   /maintenance-tickets/{id}/start   ❌ NOT EXPOSED by backend
 *   POST   /maintenance-tickets/{id}/resolve ❌ NOT EXPOSED by backend
 *   POST   /maintenance-tickets/{id}/cancel  ❌ NOT EXPOSED by backend
 *   POST   /sync/maintenance-tickets     ❌ NOT EXPOSED (PowerSync replay deferred)
 *   PATCH  /maintenance-tickets/{id}     ❌ NO update endpoint (no re-assign)
 *
 * Backend source of truth:
 *   - Controller  : MaintenanceTicketController (index / show / store / close)
 *   - Action open : OpenMaintenanceTicketAction (sets room → BLOCKED_MAINTENANCE)
 *   - Action close: CloseMaintenanceTicketAction (unblocks room only when last open)
 *   - State enum  : MaintenanceTicketStatus (CLOSED/CANCELLED = terminal)
 *
 * Per the engagement rules (no bypass of backend), calls to the
 * ❌ endpoints MUST throw loudly instead of returning a 404 silently —
 * the UI must hide these actions entirely.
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

const NOT_IMPLEMENTED_MSG =
  "Cette transition n'est pas encore exposée par le backend (voir ticket Module 16 backlog).";

class BackendEndpointNotImplementedError extends Error {
  public constructor() {
    super(NOT_IMPLEMENTED_MSG);
    this.name = "BackendEndpointNotImplementedError";
  }
}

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
   * Mark an OPEN ticket as IN_PROGRESS.
   * ❌ BACKEND NOT EXPOSED — see file header. Throws loudly to surface
   *    the gap in test logs instead of silently returning a 404.
   */
  public async startTicket(_id: string): Promise<ApiResponse<MaintenanceTicket>> {
    throw new BackendEndpointNotImplementedError();
  }

  /**
   * Move an IN_PROGRESS ticket to RESOLVED.
   * ❌ BACKEND NOT EXPOSED.
   */
  public async resolveTicket(
    _id: string,
    _input: { resolution_note?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    throw new BackendEndpointNotImplementedError();
  }

  /**
   * Cancel a ticket (false alarm / superseded).
   * ❌ BACKEND NOT EXPOSED.
   */
  public async cancelTicket(
    _id: string,
    _input: { reason?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    throw new BackendEndpointNotImplementedError();
  }

  /**
   * Bulk upsert for PowerSync offline replay.
   * ❌ BACKEND NOT EXPOSED — sync replay deferred to Module 16 Phase 3.
   */
  public async syncTickets(_payload: {
    tickets: unknown[];
    terminal_id?: string | null;
  }): Promise<unknown> {
    throw new BackendEndpointNotImplementedError();
  }
}
