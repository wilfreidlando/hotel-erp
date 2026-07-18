/**
 * Module 16 (Support) — Customer support / ticketing client.
 *
 * Two endpoint groups:
 *   - /api/v1/support/*       — customer-facing (owner scope)
 *   - /api/v1/platform/support/* — vendor console (cross-tenant)
 *
 * Both are exposed on the same client; the caller picks the
 * right method (`ownerList` vs `vendorList`, etc.) so the
 * intent is explicit at the call site.
 */
import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateSupportTicketInput,
  PaginatedResult,
  ReplySupportTicketInput,
  SupportMessage,
  SupportTicket,
  SupportTicketStatus,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListSupportTicketsArgs {
  status?: SupportTicketStatus;
  priority?: string;
  group_id?: UUID;
  sla_breached?: boolean;
  page?: number;
  per_page?: number;
}

export class SupportClient {
  public constructor(private readonly http: HttpClient) {}

  // ─── Owner-facing ──────────────────────────────────────────────────────

  public async ownerList(
    args?: { status?: SupportTicketStatus },
  ): Promise<PaginatedResult<SupportTicket>> {
    return this.http.fetchJson<PaginatedResult<SupportTicket>>(
      "/support/tickets",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async ownerGet(id: UUID): Promise<ApiResponse<SupportTicket>> {
    return this.http.fetchJson<ApiResponse<SupportTicket>>(`/support/tickets/${id}`);
  }

  public async ownerCreate(
    input: CreateSupportTicketInput,
  ): Promise<ApiResponse<SupportTicket>> {
    return this.http.fetchJson<ApiResponse<SupportTicket>>("/support/tickets", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async ownerReply(
    id: UUID,
    input: ReplySupportTicketInput,
  ): Promise<ApiResponse<SupportMessage>> {
    return this.http.fetchJson<ApiResponse<SupportMessage>>(
      `/support/tickets/${id}/messages`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ─── Vendor-facing (cross-tenant) ──────────────────────────────────────

  public async vendorList(
    args?: ListSupportTicketsArgs,
  ): Promise<PaginatedResult<SupportTicket>> {
    return this.http.fetchJson<PaginatedResult<SupportTicket>>(
      "/platform/support/tickets",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async vendorGet(id: UUID): Promise<ApiResponse<SupportTicket>> {
    return this.http.fetchJson<ApiResponse<SupportTicket>>(
      `/platform/support/tickets/${id}`,
    );
  }

  public async vendorReply(
    id: UUID,
    input: ReplySupportTicketInput,
  ): Promise<ApiResponse<SupportMessage>> {
    return this.http.fetchJson<ApiResponse<SupportMessage>>(
      `/platform/support/tickets/${id}/messages`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async vendorChangeStatus(
    id: UUID,
    status: SupportTicketStatus,
  ): Promise<ApiResponse<SupportTicket>> {
    return this.http.fetchJson<ApiResponse<SupportTicket>>(
      `/platform/support/tickets/${id}/status`,
      { method: "PATCH", body: JSON.stringify({ status }) },
    );
  }
}
