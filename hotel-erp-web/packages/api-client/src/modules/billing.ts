/**
 * Module 30 (Facturation), Module 31 (Caisse), Module 14 (Check-out folio).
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
  CashSession,
  CityLedgerAccount,
  CloseCashSessionInput,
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
  OpenCashSessionInput,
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
      "/billing/invoices",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getInvoice(id: UUID): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/billing/invoices/${id}`);
  }
  public async createInvoice(input: CreateInvoiceInput): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/billing/invoices`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async issueInvoice(id: UUID): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/billing/invoices/${id}/issue`, {
      method: "POST",
    });
  }
  public async cancelInvoice(id: UUID, reason: string): Promise<ApiResponse<Invoice>> {
    return this.http.fetchJson<ApiResponse<Invoice>>(`/billing/invoices/${id}/cancel`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async downloadInvoicePdf(id: UUID): Promise<Blob> {
    return this.http.fetchJson<Blob>(`/billing/invoices/${id}/pdf`);
  }

  // ---- Credit notes (avoirs) ------------------------------------------
  public async createCreditNote(input: CreateCreditNoteInput): Promise<ApiResponse<CreditNote>> {
    return this.http.fetchJson<ApiResponse<CreditNote>>(`/billing/credit-notes`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async getCreditNote(id: UUID): Promise<ApiResponse<CreditNote>> {
    return this.http.fetchJson<ApiResponse<CreditNote>>(`/billing/credit-notes/${id}`);
  }

  // ---- Payments --------------------------------------------------------
  public async listPayments(args?: ListPaymentsArgs): Promise<PaginatedResult<Payment>> {
    return this.http.fetchJson<PaginatedResult<Payment>>(
      "/billing/payments",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createPayment(input: CreatePaymentInput): Promise<ApiResponse<Payment>> {
    return this.http.fetchJson<ApiResponse<Payment>>(`/billing/payments`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async refundPayment(id: UUID, reason: string): Promise<ApiResponse<Payment>> {
    return this.http.fetchJson<ApiResponse<Payment>>(`/billing/payments/${id}/refund`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- Receivables (créances) ----------------------------------------
  public async listReceivables(args?: ListReceivablesArgs): Promise<PaginatedResult<Receivable>> {
    return this.http.fetchJson<PaginatedResult<Receivable>>(
      "/billing/receivables",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async sendReminder(id: UUID): Promise<ApiResponse<Receivable>> {
    return this.http.fetchJson<ApiResponse<Receivable>>(`/billing/receivables/${id}/remind`, {
      method: "POST",
    });
  }
  public async writeOff(id: UUID, reason: string): Promise<ApiResponse<Receivable>> {
    return this.http.fetchJson<ApiResponse<Receivable>>(`/billing/receivables/${id}/write-off`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- City ledger -----------------------------------------------------
  public async listCityLedger(args?: ListCityLedgerArgs): Promise<PaginatedResult<CityLedgerAccount>> {
    return this.http.fetchJson<PaginatedResult<CityLedgerAccount>>(
      "/billing/city-ledger",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getCityLedgerAccount(id: UUID): Promise<ApiResponse<CityLedgerAccount>> {
    return this.http.fetchJson<ApiResponse<CityLedgerAccount>>(`/billing/city-ledger/${id}`);
  }
  public async createCityLedgerAccount(
    input: CreateCityLedgerAccountInput,
  ): Promise<ApiResponse<CityLedgerAccount>> {
    return this.http.fetchJson<ApiResponse<CityLedgerAccount>>(`/billing/city-ledger`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateCityLedgerAccount(
    id: UUID,
    input: Partial<CreateCityLedgerAccountInput>,
  ): Promise<ApiResponse<CityLedgerAccount>> {
    return this.http.fetchJson<ApiResponse<CityLedgerAccount>>(`/billing/city-ledger/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  // ---- Cash session (Module 31) --------------------------------------
  public async getCurrentCashSession(establishmentId: UUID): Promise<ApiResponse<CashSession | null>> {
    return this.http.fetchJson<ApiResponse<CashSession | null>>(
      `/billing/cash-sessions/current`,
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async openCashSession(input: OpenCashSessionInput): Promise<ApiResponse<CashSession>> {
    return this.http.fetchJson<ApiResponse<CashSession>>(`/billing/cash-sessions`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async closeCashSession(id: UUID, input: CloseCashSessionInput): Promise<ApiResponse<CashSession>> {
    return this.http.fetchJson<ApiResponse<CashSession>>(`/billing/cash-sessions/${id}/close`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async getCashSession(id: UUID): Promise<ApiResponse<CashSession>> {
    return this.http.fetchJson<ApiResponse<CashSession>>(`/billing/cash-sessions/${id}`);
  }
}
