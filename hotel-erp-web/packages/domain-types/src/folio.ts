/**
 * Folio aggregate (X1 — ADR-0013).
 *
 * A folio is the central billing object of a guest stay. It is opened
 * at check-in (M14) and receives postings from every operational
 * module that records a charge against the guest:
 *
 *   - M14 Check-in/out — supplements, room rate postings
 *   - M17 Minibar      — consumption postings
 *   - M19 POS         — food & beverage postings
 *   - M20 Room service — in-room dining
 *   - M21 Spa/Sport   — wellness bookings
 *   - M22 Conference  — meeting room + extras
 *   - M30 Invoicing   — taxes, fees
 *
 * Folio lines are **immutable** — corrections happen via a reversal
 * line that points back to the original (Vol.1 §Module 30 accounting
 * integrity requirement).
 */

import type { ISODateString, UUID } from "./common";

export type FolioStatus = "OPEN" | "CLOSED" | "CANCELLED";

/**
 * Sprint M3 — Multi-folios per reservation (DCD Vol.1 §Module 14).
 * GUEST is the default; the others let a single reservation split
 * charges across multiple payers (corporate via city ledger, group
 * members, accompanying guests, etc.).
 */
export type FolioType = "GUEST" | "CITY" | "PERSONAL" | "GROUP";

export const FOLIO_TYPE_LABEL: Record<FolioType, string> = {
  GUEST: "Client",
  CITY: "Entreprise / City ledger",
  PERSONAL: "Personnel (accompagnant)",
  GROUP: "Groupe",
};

export type FolioLineKind =
  | "ROOM" // nightly room charge
  | "FOOD_BEVERAGE" // POS, room service
  | "MINIBAR"
  | "SPA"
  | "PARKING"
  | "LAUNDRY"
  | "WELLNESS"
  | "CONFERENCE"
  | "EXTRA_BED"
  | "PET"
  | "CITY_TAX"
  | "VAT"
  | "TOURISM_TAX"
  | "GESTURE_COMMERCIAL" // negative line — commercial gesture (goodwill)
  | "PAYMENT" // payment received
  | "REFUND" // refund issued
  | "DEPOSIT"
  | "ADJUSTMENT" // manual adjustment with reason
  | "TRANSFER"; // inter-folio transfer

export type FolioLineSource =
  | "MANUAL"
  | "RESERVATION"
  | "CHECK_IN"
  | "CHECK_OUT"
  | "POS"
  | "ROOM_SERVICE"
  | "MINIBAR"
  | "SPA"
  | "MAINTENANCE"
  | "INVOICE"
  | "PAYMENT";

export interface FolioLine {
  id: UUID;
  folio_id: UUID;
  kind: FolioLineKind;
  /** Negative amount = credit / payment / gesture. */
  amount: string;
  /** Net of taxes (Vol.1 §Module 30). */
  amount_ht: string;
  /** Tax amount. */
  amount_tax: string;
  currency: string;
  /** Free-text label shown on the folio (e.g. "Room 201 — Deluxe — night 1/3"). */
  label: string;
  /**
   * Per-line description — used by invoice-style displays. Falls
   * back to {@link label} when omitted by the caller.
   */
  description?: string;
  /** Number of units. Defaults to 1 when omitted. */
  quantity: number;
  /** Per-unit price in cents (used by the invoice-style rendering). */
  unit_price_cents: number;
  /** Convenience: pre-computed total in cents (quantity × unit_price). */
  total_cents: number;
  /** Per-line date — used by the night audit (M30) to post room charges. */
  posted_on: string;
  /** Time the line was created. */
  posted_at: ISODateString;
  /** Back-compat alias — older UIs render this as `occurred_at`. */
  occurred_at?: ISODateString;
  /** Provenance — every line points back to its origin. */
  source_module: FolioLineSource;
  source_id: UUID | null;
  /** Reference to the line this one reverses (for adjustments). */
  reverses_line_id: UUID | null;
  /** Tax codes applied to this line. */
  taxes: Array<{ code: string; rate: string; amount: string }>;
  posted_by_user_id: UUID;
  /** Terminal id when posted from a POS / reception terminal. */
  terminal_id: UUID | null;
  /** Free-text internal note (not shown on the guest invoice). */
  internal_note: string | null;
}

export interface Folio {
  id: UUID;
  /** Establishment that owns this folio. */
  establishment_id: UUID;
  /** The reservation that opened this folio (one per folio in the
   *  common case; split groups may have multiple). */
  reservation_id: UUID;
  /** Sprint M3 — discriminator for the four folio types
   *  (GUEST / CITY / PERSONAL / GROUP). */
  folio_type: FolioType;
  /** Optional city_ledger_account_id when folio_type === "CITY". */
  city_ledger_account_id: UUID | null;
  /** The reservation line that opened this folio (for master reservations). */
  reservation_line_id: UUID | null;
  /** The primary guest on the folio. */
  guest_id: UUID;
  /** Room assigned at check-in (null until check-in). */
  room_id: UUID | null;
  status: FolioStatus;
  currency: string;
  /** Sum of all non-payment lines. Computed server-side. */
  total_charges: string;
  /** Sum of all payment/deposit/gesture lines. Computed server-side. */
  total_payments: string;
  total_taxes: string;
  /** Charges − payments (decimal-string for UI). */
  balance: string;
  /** Charges − payments in cents — convenience field for fast arithmetic. */
  balance_cents: number;
  /** When the folio was opened (= check-in timestamp). */
  opened_at: ISODateString;
  /** When the folio was closed (= check-out timestamp). */
  closed_at: ISODateString | null;
  /** When the invoice was issued. */
  invoiced_at: ISODateString | null;
  invoice_number: string | null;
  /** True if this folio was routed to a city-ledger account (M12). */
  is_city_ledger: boolean;
  /** The lines, ordered by `posted_at`. */
  lines: FolioLine[];
  /** Offline-first contract (ADR-0004). */
  lamport_seq: number;
  created_offline: boolean;
  terminal_id: UUID | null;
  synced_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

/**
 * Add-folio-line payload — used by the night audit and by the
 * cross-module integrations that post charges.
 *
 * The simpler "invoice-style" payload (description/quantity/unit_price)
 * lives on {@link PostChargeInput}; that one is what the front-office
 * UI uses when a receptionist posts a charge manually.
 */
export interface AddFolioLineInput {
  kind: FolioLineKind;
  amount: string;
  amount_ht?: string | null;
  amount_tax?: string | null;
  currency: string;
  label: string;
  posted_on: string;
  source_module: FolioLineSource;
  source_id?: UUID | null;
  reverses_line_id?: UUID | null;
  taxes?: Array<{ code: string; rate: string; amount: string }>;
  internal_note?: string | null;
}

/**
 * Cross-module payload — what M19/M17/M20/M21 send when they post a
 * charge. Mirrors the invoice line shape used by the API client.
 */
export interface PostChargeInput {
  folio_id: UUID;
  description: string;
  quantity: number;
  unit_price_cents: number;
  tax_id?: UUID | null;
  /** Provenance — drives the {@link FolioLine.source_module} on the server. */
  source?: string;
  /** Idempotency key — required for offline / retry-safe writes. */
  idempotency_key?: string;
}

export interface RecordPaymentInput {
  folio_id: UUID;
  /** Canonical payment mode — see {@link PaymentMode}. */
  method: string;
  /** Decimal amount (string for monetary precision). */
  amount: number | string;
  currency: string;
  /** Payment provider reference (Stripe charge id, etc.). */
  provider_reference?: string | null;
  /** Idempotency key — required for offline / retry-safe writes. */
  idempotency_key?: string;
  /** Optional — apply to a specific line. */
  applied_to_line_id?: UUID | null;
  /** Convenience alias — some pages pass `payment_method_code` instead of `method`. */
  payment_method_code?: string;
}
