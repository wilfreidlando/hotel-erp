/**
 * M32 — Accounting client (Sprint C4).
 *
 * Mirrors `app/Domain/Accounting/Models/{ChartOfAccount,
 * AccountingEntry, AccountingJournal, AccountingLettering}.php`
 * on the backend. Used by the back-office /accounting page (chart
 * of accounts treeview, journal listing, trial balance, FEC export).
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export type AccountType = "ASSET" | "LIABILITY" | "INCOME" | "EXPENSE" | "EQUITY";
export type JournalType = "SALES" | "PURCHASES" | "BANK" | "CASH" | "OD";

export interface ChartOfAccountDTO {
  id: string;
  establishment_id: string;
  code: string;
  label: string;
  type: AccountType;
  parent_id: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface AccountingJournalDTO {
  id: string;
  establishment_id: string;
  code: string;
  label: string;
  type: JournalType;
}

export interface AccountingEntryDTO {
  id: string;
  establishment_id: string;
  journal_id: string;
  account_id: string;
  debit_cents: number;
  credit_cents: number;
  entry_date: string;
  document_ref: string | null;
  label: string;
  validated: boolean;
  fiscal_year: number;
  fiscal_month: number;
  source_module: string | null;
  source_id: string | null;
}

export interface AccountingLetteringDTO {
  id: string;
  establishment_id: string;
  account_id: string;
  entry_id: string;
  matched_at: string | null;
  partial: boolean;
  residual_cents: number;
  note: string | null;
}

export interface TrialBalanceRow {
  account_id: string;
  account_code: string | null;
  account_label: string | null;
  account_type: AccountType | null;
  debit_cents: number;
  credit_cents: number;
  balance_cents: number;
}

export class AccountingClient {
  public constructor(private readonly http: HttpClient) {}

  public async chartOfAccounts(): Promise<ApiResponse<ChartOfAccountDTO[]>> {
    return this.http.fetchJson<ApiResponse<ChartOfAccountDTO[]>>(
      "/establishment/accounting/chart-of-accounts",
    );
  }

  public async generalLedger(opts: {
    account_code?: string;
    from?: string;
    to?: string;
    fiscal_year?: number;
  } = {}): Promise<ApiResponse<AccountingEntryDTO[]>> {
    const params: Record<string, string> = {};
    if (opts.account_code) params.account_code = opts.account_code;
    if (opts.from) params.from = opts.from;
    if (opts.to) params.to = opts.to;
    if (opts.fiscal_year !== undefined) params.fiscal_year = String(opts.fiscal_year);
    return this.http.fetchJson<ApiResponse<AccountingEntryDTO[]>>(
      "/establishment/accounting/general-ledger",
      {},
      { params },
    );
  }

  public async trialBalance(opts: { fiscal_year?: number } = {}): Promise<ApiResponse<TrialBalanceRow[]>> {
    const params: Record<string, string> = {};
    if (opts.fiscal_year !== undefined) params.fiscal_year = String(opts.fiscal_year);
    return this.http.fetchJson<ApiResponse<TrialBalanceRow[]>>(
      "/establishment/accounting/trial-balance",
      {},
      { params },
    );
  }

  public async showJournal(
    id: string,
    opts: { from?: string; to?: string } = {},
  ): Promise<ApiResponse<AccountingEntryDTO[]>> {
    const params: Record<string, string> = {};
    if (opts.from) params.from = opts.from;
    if (opts.to) params.to = opts.to;
    return this.http.fetchJson<ApiResponse<AccountingEntryDTO[]>>(
      `/establishment/accounting/journal/${id}`,
      {},
      { params },
    );
  }

  public async postEntry(input: {
    establishment_id: string;
    journal_code: string;
    fiscal_year: number;
    fiscal_month: number;
    entry_date: string;
    document_ref?: string | null;
    lines: Array<{
      account_code: string;
      debit_cents?: number;
      credit_cents?: number;
      label: string;
    }>;
  }): Promise<ApiResponse<{ debit: AccountingEntryDTO; credit: AccountingEntryDTO }>> {
    return this.http.fetchJson<ApiResponse<{ debit: AccountingEntryDTO; credit: AccountingEntryDTO }>>(
      "/establishment/accounting/entries",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async lettrage(accountCode: string): Promise<ApiResponse<AccountingLetteringDTO[]>> {
    return this.http.fetchJson<ApiResponse<AccountingLetteringDTO[]>>(
      `/establishment/accounting/lettrage/${encodeURIComponent(accountCode)}`,
      { method: "POST" },
    );
  }

  /**
   * FEC export — returns the URL the browser should hit directly.
   * The file is streamed by the backend (text/plain attachment).
   */
  public fecExportUrl(opts: { fiscal_year?: number } = {}): string {
    const params = new URLSearchParams();
    if (opts.fiscal_year !== undefined) params.set("fiscal_year", String(opts.fiscal_year));
    const qs = params.toString();
    return qs ? `/establishment/accounting/export/fec?${qs}` : "/establishment/accounting/export/fec";
  }
}