/**
 * Module 30 — Facturation & Module 31 — Caisse.
 *
 * Three aggregates:
 *   - Folio (already in `./folio.ts` — the live running account of a stay)
 *   - Invoice (the legal document issued at checkout)
 *   - Payment (records of money movement against a folio or invoice)
 *
 * Plus credit notes (avoirs) and city-ledger tracking (deferred payment
 * for partner companies).
 */

import type { ISODateString, UUID } from "./common";
import type { FolioLineSource } from "./folio";

// ---- Invoice (legal document) ----------------------------------------

export type InvoiceStatus = "draft" | "issued" | "paid" | "partially_paid" | "overdue" | "cancelled" | "credited";
export type InvoiceScope = "GLOBAL" | "ACCOMMODATION" | "F_B" | "EXTRAS";

export interface InvoiceTaxLine {
  code: string;
  label: string;
  /** Decimal rate (e.g. 0.20 for 20% VAT). */
  rate: string;
  base: string;
  amount: string;
  is_inclusive: boolean;
}

export interface InvoiceLine {
  id: UUID;
  invoice_id: UUID;
  source: FolioLineSource;
  source_id: UUID | null;
  description: string;
  quantity: number;
  unit_price: string;
  amount: string;
  tax_lines: InvoiceTaxLine[];
  date: ISODateString;
}

export interface Invoice {
  id: UUID;
  number: string;
  establishment_id: UUID;
  /** Customer billed (guest or company city-ledger account). */
  customer_id: UUID;
  customer_kind: "GUEST" | "COMPANY";
  customer_name: string;
  customer_address: string | null;
  customer_tax_id: string | null;
  /** Optional source — most invoices are linked to a folio. */
  folio_id: UUID | null;
  reservation_id: UUID | null;
  /** Scope controls which lines are aggregated (GLOBAL = all). */
  scope: InvoiceScope;
  currency: string;
  subtotal: string;
  tax_total: string;
  total: string;
  /** Amount already settled. */
  paid_amount: string;
  /** Remaining amount due. */
  balance: string;
  status: InvoiceStatus;
  /** Date the invoice was formally issued (sent to the customer). */
  issued_at: ISODateString | null;
  /** Date the invoice was fully settled. */
  paid_at: ISODateString | null;
  /** Date the invoice becomes past-due. */
  due_at: ISODateString | null;
  /** City-ledger account, when the customer is a partner company. */
  city_ledger_account_id: UUID | null;
  lines: InvoiceLine[];
  tax_lines: InvoiceTaxLine[];
  /** Original invoice this credit note refunds (for avoirs). */
  refunds_invoice_id: UUID | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateInvoiceInput {
  establishment_id: UUID;
  customer_id: UUID;
  customer_kind: "GUEST" | "COMPANY";
  scope?: InvoiceScope;
  folio_id?: UUID | null;
  reservation_id?: UUID | null;
  /** Filter — when scope ≠ GLOBAL, restrict to these sources. */
  line_sources?: FolioLineSource[];
  /** Custom due date for the invoice. Defaults to +30 days from issue. */
  due_at?: ISODateString | null;
  /** Bill a specific company account (city ledger). */
  city_ledger_account_id?: UUID | null;
  /** Free-form notes visible on the printed document. */
  notes?: string | null;
}

// ---- Payments --------------------------------------------------------

export type PaymentMode =
  | "CASH"
  | "CARD"
  | "BANK_TRANSFER"
  | "CHECK"
  | "CITY_LEDGER"
  | "VOUCHER"
  | "ONLINE_GATEWAY";

export type PaymentStatus = "pending" | "captured" | "posted" | "refunded" | "voided" | "failed";

export interface Payment {
  id: UUID;
  establishment_id: UUID;
  /** Either a folio or an invoice is the receiver. Exactly one. */
  folio_id: UUID | null;
  invoice_id: UUID | null;
  method: PaymentMode;
  status: PaymentStatus;
  amount: string;
  currency: string;
  /** Provider reference (card auth code, transfer id, etc.). */
  provider_reference: string | null;
  /** Card last-4 if applicable. */
  card_brand: string | null;
  card_last4: string | null;
  /** Optional split — used for split billing (hotel + resto on one stay). */
  split_invoice_id: UUID | null;
  /** Authored by user. */
  received_by_user_id: UUID | null;
  received_at: ISODateString;
  /** Free-form notes. */
  notes: string | null;
  created_at: ISODateString;
}

export interface CreatePaymentInput {
  establishment_id: UUID;
  method: PaymentMode;
  amount: string;
  currency: string;
  folio_id?: UUID | null;
  invoice_id?: UUID | null;
  provider_reference?: string | null;
  card_brand?: string | null;
  card_last4?: string | null;
  /** Optional — split the payment across two invoices (e.g. hébergement + F&B). */
  split_invoice_id?: UUID | null;
  notes?: string | null;
}

// ---- Credit notes (avoirs) -------------------------------------------

export interface CreditNote {
  id: UUID;
  number: string;
  establishment_id: UUID;
  invoice_id: UUID;
  reason: string;
  /** Lines mirror the invoice structure but with negative amounts. */
  lines: InvoiceLine[];
  subtotal: string;
  tax_total: string;
  total: string;
  status: "draft" | "issued" | "applied";
  issued_at: ISODateString | null;
  created_at: ISODateString;
}

export interface CreateCreditNoteInput {
  invoice_id: UUID;
  reason: string;
}

// ---- City ledger ------------------------------------------------------

export interface CityLedgerAccount {
  id: UUID;
  establishment_id: UUID;
  /** Partner / company identifier (Module 12). */
  partner_id: UUID;
  partner_name: string;
  /** Short code displayed in selectors (e.g. "ACME-FR"). */
  code: string;
  /** Friendly display name — back-compat alias for {@link partner_name}. */
  name: string;
  /** Allowed credit limit in the establishment's currency. */
  credit_limit: string;
  /** Outstanding amount currently unsettled. */
  balance: string;
  /** Payment terms in days. */
  payment_terms_days: number;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateCityLedgerAccountInput {
  establishment_id: UUID;
  partner_id: UUID;
  credit_limit: string;
  payment_terms_days?: number;
}

// ---- Cash (Module 31) -------------------------------------------------

export type CashSessionStatus = "open" | "closed";

export interface CashSession {
  id: UUID;
  establishment_id: UUID;
  opened_by_user_id: UUID;
  opened_at: ISODateString;
  /** Initial float at session open. */
  opening_float: string;
  /** Theoretical balance when closed. */
  closing_theoretical: string;
  /** Actually-counted balance at close. */
  closing_actual: string | null;
  /** Discrepancy (actual - theoretical). Negative = cash short. */
  discrepancy: string | null;
  status: CashSessionStatus;
  closed_by_user_id: UUID | null;
  closed_at: ISODateString | null;
  notes: string | null;
}

export interface OpenCashSessionInput {
  establishment_id: UUID;
  opening_float: string;
  notes?: string | null;
}

export interface CloseCashSessionInput {
  closing_actual: string;
  notes?: string | null;
}

// ---- Outstanding balance tracking (Module 30 — créances) ----------

export interface Receivable {
  id: UUID;
  establishment_id: UUID;
  invoice_id: UUID;
  customer_name: string;
  amount: string;
  currency: string;
  /** Days past the due date. */
  days_overdue: number;
  status: "in_collection" | "escalated" | "written_off" | "settled";
  last_reminder_at: ISODateString | null;
  reminder_count: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

// ---- List query types ------------------------------------------------

export interface ListInvoicesArgs {
  establishment_id?: UUID;
  status?: InvoiceStatus;
  customer_id?: UUID;
  from?: ISODateString;
  to?: ISODateString;
  scope?: InvoiceScope;
  page?: number;
  per_page?: number;
}

export interface ListPaymentsArgs {
  establishment_id?: UUID;
  /** Filter by the folio this payment was posted to. */
  folio_id?: UUID;
  /** Filter by the invoice this payment was posted to. */
  invoice_id?: UUID;
  method?: PaymentMode;
  status?: PaymentStatus;
  from?: ISODateString;
  to?: ISODateString;
  page?: number;
  per_page?: number;
}

export interface ListReceivablesArgs {
  establishment_id?: UUID;
  status?: Receivable["status"];
  page?: number;
  per_page?: number;
}

export interface ListCityLedgerArgs {
  establishment_id?: UUID;
  is_active?: boolean;
  page?: number;
  per_page?: number;
}
