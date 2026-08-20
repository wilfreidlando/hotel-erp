/**
 * Module 30 (Facturation), Module 14 (Check-out folio).
 *
 * La caisse (Module 31) est `PosClient` uniquement depuis chantier 5,
 * Lot 4 (M31-É1) — voir son commentaire d'en-tête.
 *
 * Mirrors `hotel-erp-api/routes/api.php` (the routes will land in
 * Phase 4 — see ADR-0014 §"Report an endpoint that doesn't exist").
 * For now, the client surfaces the future API contract so feature
 * code can call typed methods immediately; if the endpoint is missing
 * on the server, `ApiError.status === 404` surfaces at runtime.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CityLedgerAccount,
  CreateCityLedgerAccountInput,
  CreateCreditNoteInput,
  CreateInvoiceInput,
  CreatePaymentInput,
  CreditNote,
  Invoice,
  ListCityLedgerArgs,
  ListInvoicesArgs,
  ListPaymentsArgs,
  ListReceivablesArgs,
  PaginatedResult,
  Payment,
  Receivable,
  UUID,
} from "@hotel-erp/domain-types";

export class BillingClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Invoices --------------------------------------------------------
  public async listInvoices(args?: ListInvoicesArgs): Promise<PaginatedResult<Invoice>> {
    return this.http.fetchJson<PaginatedResult<Invoice>>(
      "/establishment/billing/invoices",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getInvoice(id: UUID): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/establishment/billing/invoices/${id}`);
  }
  public async createInvoice(input: CreateInvoiceInput): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/establishment/billing/invoices`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async issueInvoice(id: UUID): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/establishment/billing/invoices/${id}/issue`, {
      method: "POST",
    });
  }
  public async cancelInvoice(id: UUID, reason: string): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/establishment/billing/invoices/${id}/cancel`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  /**
   * Chantier 21 — corrigé : `fetchJson()` appelle systématiquement
   * `res.json()`, ce qui échoue sur un flux PDF binaire (jamais
   * exercé jusqu'ici, aucun écran n'appelait cette méthode). Le
   * client expose déjà `fetchBlob()` exactement pour ce cas (voir son
   * en-tête, `http-client.ts`) — jamais branché ici.
   */
  public async downloadInvoicePdf(id: UUID): Promise<Blob> {
    return this.http.fetchBlob(`/establishment/billing/invoices/${id}/pdf`);
  }

  // ---- Credit notes (avoirs) ------------------------------------------
  public async createCreditNote(input: CreateCreditNoteInput): Promise<ApiResponse<CreditNote>> {
    return this.http.fetchJson<ApiResponse<CreditNote>>(`/establishment/billing/credit-notes`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async getCreditNote(id: UUID): Promise<ApiResponse<CreditNote>> {
    return this.http.fetchJson<ApiResponse<CreditNote>>(`/establishment/billing/credit-notes/${id}`);
  }

  // ---- Payments --------------------------------------------------------
  public async listPayments(args?: ListPaymentsArgs): Promise<PaginatedResult<Payment>> {
    return this.http.fetchJson<PaginatedResult<Payment>>(
      "/establishment/billing/payments",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createPayment(input: CreatePaymentInput): Promise<ApiResponse<Payment>> {
    return this.http.fetchJson<ApiResponse<Payment>>(`/establishment/billing/payments`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async refundPayment(id: UUID, reason: string): Promise<ApiResponse<Payment>> {
    return this.http.fetchJson<ApiResponse<Payment>>(`/establishment/billing/payments/${id}/refund`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- Receivables (créances) ----------------------------------------
  public async listReceivables(args?: ListReceivablesArgs): Promise<PaginatedResult<Receivable>> {
    return this.http.fetchJson<PaginatedResult<Receivable>>(
      "/establishment/billing/receivables",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async sendReminder(id: UUID): Promise<ApiResponse<Receivable>> {
    return this.http.fetchJson<ApiResponse<Receivable>>(`/establishment/billing/receivables/${id}/remind`, {
      method: "POST",
    });
  }
  public async writeOff(id: UUID, reason: string): Promise<ApiResponse<Receivable>> {
    return this.http.fetchJson<ApiResponse<Receivable>>(`/establishment/billing/receivables/${id}/write-off`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- City ledger -----------------------------------------------------
  public async listCityLedger(args?: ListCityLedgerArgs): Promise<PaginatedResult<CityLedgerAccount>> {
    return this.http.fetchJson<PaginatedResult<CityLedgerAccount>>(
      "/establishment/billing/city-ledger",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getCityLedgerAccount(id: UUID): Promise<ApiResponse<CityLedgerAccount>> {
    return this.http.fetchJson<ApiResponse<CityLedgerAccount>>(`/establishment/billing/city-ledger/${id}`);
  }
  public async createCityLedgerAccount(
    input: CreateCityLedgerAccountInput,
  ): Promise<ApiResponse<CityLedgerAccount>> {
    return this.http.fetchJson<ApiResponse<CityLedgerAccount>>(`/establishment/billing/city-ledger`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateCityLedgerAccount(
    id: UUID,
    input: Partial<CreateCityLedgerAccountInput>,
  ): Promise<ApiResponse<CityLedgerAccount>> {
    return this.http.fetchJson<ApiResponse<CityLedgerAccount>>(`/establishment/billing/city-ledger/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  // Chantier 5, Lot 4 (M31-É1) — les quatre méthodes de session de
  // caisse qui vivaient ici ciblaient `establishment/billing/
  // cash-sessions/*`, une route supprimée : deuxième point d'entrée
  // pour la même opération, sans appelant réel (vérifié par recherche
  // exhaustive — aucun écran n'utilisait `client.billing.*CashSession*`).
  // Le seul chemin réel est `PosClient` → `establishment/pos/
  // cash-session/*`, câblé depuis `cash-session-page.tsx`.
}
