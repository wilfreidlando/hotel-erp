/**
 * Module 16 — Maintenance tickets.
 *
 * Endpoint mapping (see `hotel-erp-api/routes/api.establishment.php`):
 *   GET    establishment/maintenance-tickets                  list
 *   POST   establishment/maintenance-tickets                  open
 *   GET    establishment/maintenance-tickets/{id}             show
 *   POST   establishment/maintenance-tickets/{id}/start       OPEN → IN_PROGRESS
 *   POST   establishment/maintenance-tickets/{id}/resolve     IN_PROGRESS → RESOLVED
 *   POST   establishment/maintenance-tickets/{id}/cancel      * → CANCELLED
 *   POST   establishment/maintenance-tickets/{id}/close       RESOLVED → CLOSED
 *
 * State machine: see {@see \App\Domain\Maintenance\Models\MaintenanceTicketStatus::canTransitionTo()}.
 *
 * Chantier 5, Lot 5 — ce client ciblait `/maintenance-tickets/*`
 * (sans le préfixe `establishment/`), la route historique
 * `routes/api.php` documente elle-même comme legacy et sans le
 * middleware `ScopeToCurrentEstablishment` (`TenantScope` refuse
 * alors toute lecture/écriture — échec systématique, jamais une
 * fuite de données, mais un module entièrement inopérant en ligne
 * comme hors-ligne). Migré vers la route canonique, comme les autres
 * domaines établissement (POS, Folio, Billing).
 *
 * `syncTickets` (bulk, jamais exposée côté serveur) est retirée :
 * ADR-0050 §2.2 — Maintenance est un domaine « par ligne », chaque
 * mutation réutilise directement les endpoints ci-dessus via
 * `pending_mutations`, pas un endpoint `/sync/*` dédié.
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

  public async listTickets(
    args?: ListMaintenanceTicketsArgs,
  ): Promise<PaginatedResult<MaintenanceTicket>> {
    return this.http.fetchJson<PaginatedResult<MaintenanceTicket>>(
      `/establishment/maintenance-tickets`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async getTicket(id: string): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/establishment/maintenance-tickets/${id}`,
    );
  }

  public async openTicket(
    input: OpenMaintenanceTicketInput,
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(`/establishment/maintenance-tickets`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async startTicket(id: string): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/establishment/maintenance-tickets/${id}/start`,
      { method: "POST" },
    );
  }

  public async resolveTicket(
    id: string,
    input: {
      resolution_note?: string | null;
      parts_used?: Array<{ stock_item_id: string; quantity: number }>;
    } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/establishment/maintenance-tickets/${id}/resolve`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async cancelTicket(
    id: string,
    input: { reason?: string | null } = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/establishment/maintenance-tickets/${id}/cancel`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async closeTicket(
    id: string,
    input: CloseMaintenanceTicketInput = {},
  ): Promise<ApiResponse<MaintenanceTicket>> {
    return this.http.fetchJson<ApiResponse<MaintenanceTicket>>(
      `/establishment/maintenance-tickets/${id}/close`,
      {
        method: "POST",
        body: JSON.stringify(input),
      },
    );
  }
}
