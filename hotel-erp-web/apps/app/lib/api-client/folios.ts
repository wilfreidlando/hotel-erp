/**
 * Folios client placeholder.
 *
 * The `folio` namespace doesn't exist on the api-client yet (X1 — folio
 * endpoints are part of the invoicing module being delivered in Phase 2).
 * Until then, this placeholder exposes the methods our hooks need and
 * routes them through the shared `HttpClient` transport so we get auth,
 * locale, tenant and `ApiError` handling for free.
 *
 * When the backend lands the folio module, swap the internal fetch
 * paths for the proper module client — the hook surface stays the same.
 */

import { ApiError, getApiClient } from "@/lib/api-client";
import type { ApiResponse, UUID } from "@hotel-erp/domain-types";

export interface FolioSummary {
  id: UUID;
  reservation_id: UUID;
  guest_id: UUID;
  status: string;
  currency: string;
  total_charges: string;
  total_payments: string;
  balance: string;
  opened_at: string;
  closed_at: string | null;
}

export interface AddFolioLineInput {
  kind: string;
  amount: string;
  currency: string;
  label: string;
  posted_on: string;
  source_module: string;
  source_id?: UUID | null;
  taxes?: Array<{ code: string; rate: string; amount: string }>;
  internal_note?: string | null;
}

export interface RecordPaymentInput {
  folio_id: UUID;
  amount: string;
  currency: string;
  payment_method_code: string;
  provider_reference?: string | null;
  applied_to_line_id?: UUID | null;
}

/**
 * Thin shim over the shared `HttpClient`. Methods mirror what the
 * future `/api/v1/folios/*` endpoints will expose.
 */
export class FoliosClient {
  private get http() {
    return getApiClient().http;
  }

  public async getFolio(id: UUID): Promise<ApiResponse<FolioSummary>> {
    try {
      return await this.http.fetchJson<ApiResponse<FolioSummary>>(`/folios/${id}`);
    } catch (err) {
      if (err instanceof ApiError && err.status === 404) {
        // Endpoint not yet implemented on the backend — surface a clear error
        // so hooks can render a "coming soon" placeholder instead of crashing.
        throw new ApiError(501, {
          data: null,
          errors: [
            {
              code: "FOLIO_NOT_IMPLEMENTED",
              message:
                "Le module folio n'est pas encore exposé par l'API backend (Phase 2).",
            },
          ],
          meta: { request_id: "n/a" },
        });
      }
      throw err;
    }
  }

  public async listFoliosForReservation(
    reservationId: UUID,
  ): Promise<ApiResponse<FolioSummary[]>> {
    try {
      return await this.http.fetchJson<ApiResponse<FolioSummary[]>>(
        `/folios?reservation_id=${encodeURIComponent(reservationId)}`,
      );
    } catch (err) {
      if (err instanceof ApiError && err.status === 404) {
        throw new ApiError(501, {
          data: null,
          errors: [
            {
              code: "FOLIO_NOT_IMPLEMENTED",
              message:
                "Le module folio n'est pas encore exposé par l'API backend (Phase 2).",
            },
          ],
          meta: { request_id: "n/a" },
        });
      }
      throw err;
    }
  }

  public async addFolioLine(
    folioId: UUID,
    input: AddFolioLineInput,
  ): Promise<ApiResponse<{ id: UUID }>> {
    return this.http.fetchJson<ApiResponse<{ id: UUID }>>(
      `/folios/${folioId}/lines`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async recordPayment(
    input: RecordPaymentInput,
  ): Promise<ApiResponse<{ id: UUID }>> {
    return this.http.fetchJson<ApiResponse<{ id: UUID }>>(
      `/folios/${input.folio_id}/payments`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }
}

let singleton: FoliosClient | null = null;

/** Returns the shared `FoliosClient` instance. */
export function getFoliosClient(): FoliosClient {
  if (!singleton) {
    singleton = new FoliosClient();
  }
  return singleton;
}