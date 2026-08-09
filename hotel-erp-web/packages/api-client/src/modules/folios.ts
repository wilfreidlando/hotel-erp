/**
 * Module 14 (Check-out folio), Module 30 (Facturation).
 *
 * Sprint F3-T1 — exposes the Folio aggregate so the front desk can
 * view charges (ROOM_CHARGE, TOURIST_TAX, POS, MANUAL), post manual
 * charges, record payments, and close the folio (when balance = 0).
 *
 * Endpoints assumed to exist on the backend:
 *   GET    /api/v1/folios?reservation_id=X
 *   GET    /api/v1/folios/{id}
 *   POST   /api/v1/folios/{id}/charges
 *   POST   /api/v1/folios/{id}/payments
 *   POST   /api/v1/folios/{id}/close
 *   GET    /api/v1/folios/{id}/audit
 *
 * If the endpoint is missing on the server, ApiError.status === 404
 * surfaces at runtime (per ADR-0014).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AuditLogEntry,
  Folio,
  FolioLine,
  PostChargeInput,
  RecordPaymentInput,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListFoliosArgs {
  establishment_id?: UUID;
  reservation_id?: UUID;
  status?: "OPEN" | "CLOSED" | "SUSPENDED" | "CANCELLED";
  page?: number;
  per_page?: number;
}

export class FoliosClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Listing / detail ------------------------------------------------

  public async listFolios(args?: ListFoliosArgs): Promise<ApiResponse<Folio[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<Folio[]>>(`/establishment/folios${qs}`);
  }

  public async getFolio(id: UUID): Promise<ApiResponse<Folio>> {
    return this.http.fetchJson<ApiResponse<Folio>>(`/establishment/folios/${id}`);
  }

  public async getFolioLines(folioId: UUID): Promise<ApiResponse<FolioLine[]>> {
    return this.http.fetchJson<ApiResponse<FolioLine[]>>(`/establishment/folios/${folioId}/lines`);
  }

  // ---- Mutations -------------------------------------------------------

  /**
   * Sprint M2-T6 — manually post a charge (e.g. minibar, spa, room
   * service) to an open folio. Used by the back-office folio page.
   */
  public async postCharge(
    folioId: UUID,
    input: PostChargeInput,
  ): Promise<ApiResponse<FolioLine>> {
    return this.http.fetchJson<ApiResponse<FolioLine>>(
      `/establishment/folios/${folioId}/charges`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  /**
   * Record a payment against the folio (cash, card, etc.).
   * Backend action: {@see \App\Domain\Folio\Actions\PostPaymentAction}
   * (or {@see RecordPaymentAction} in Billing).
   */
  public async recordPayment(
    folioId: UUID,
    input: RecordPaymentInput,
  ): Promise<ApiResponse<{ folio_id: UUID; balance_cents: number }>> {
    return this.http.fetchJson<ApiResponse<{ folio_id: UUID; balance_cents: number }>>(
      `/establishment/folios/${folioId}/payments`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  /**
   * Close the folio. Backend refuses if balance_cents !== 0
   * (`FolioNotBalancedException` → 409 FOLIO_NOT_BALANCED).
   */
  public async closeFolio(id: UUID): Promise<ApiResponse<Folio>> {
    return this.http.fetchJson<ApiResponse<Folio>>(`/establishment/folios/${id}/close`, {
      method: "POST",
    });
  }

  // ---- Audit ----------------------------------------------------------

  public async getFolioAudit(
    folioId: UUID,
  ): Promise<ApiResponse<AuditLogEntry[]>> {
    return this.http.fetchJson<ApiResponse<AuditLogEntry[]>>(`/establishment/folios/${folioId}/audit`);
  }
}