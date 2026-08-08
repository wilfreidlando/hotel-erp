/**
 * Module 14 — Check-in / Check-out + cross-cutting concerns
 * (Shift / Main courante — X2).
 *
 * This is the operational pivot of the front desk. Every check-in
 * opens a Folio (X1); every check-out closes it.
 *
 * `Shift` is a separate aggregate that lives across the day and is
 * referenced by every in-shift action (X2).
 */

import type { ISODateString, UUID } from "./common";
import type { Guest } from "./guest";
import type { Reservation } from "./reservation";

export type CheckInStatus = "PENDING" | "COMPLETED" | "REJECTED" | "CANCELLED";
export type CheckOutStatus = "PENDING" | "COMPLETED" | "REJECTED";

// ---- Check-in ----------------------------------------------------------

export interface CheckIn {
  id: UUID;
  reservation_id: UUID;
  /** Reservation line that was checked in (for master reservations, one per line). */
  reservation_line_id: UUID | null;
  establishment_id: UUID;
  guest_id: UUID;
  /** Room assigned at the desk. May differ from the reservation's
   *  pre-assigned room (Vol.1 §Module 14 — "attribution en tenant
   *  compte des préférences du client"). */
  assigned_room_id: UUID | null;
  /** Identity document scanned at the desk (Vol.1 — fiche de police). */
  document_type: string | null;
  document_number_last4: string | null;
  /** Encrypted full document number — only server-side decryption reveals it. */
  document_number_encrypted: string | null;
  /** E-signature receipt (Vol.1 §Module 14 — signature électronique). */
  signature_data_url: string | null;
  signature_captured_at: ISODateString | null;
  /** Guarantee — taken at check-in (X6). */
  guarantee_type: string | null;
  guarantee_amount: string | null;
  guarantee_reference: string | null;
  /** The folio that was opened. */
  folio_id: UUID;
  /** Vol.1 §Module 14 — "policière" form generated on check-in. */
  police_form_generated: boolean;
  police_form_document_id: UUID | null;
  status: CheckInStatus;
  /** Local-context fields (offline-first). */
  terminal_id: UUID | null;
  created_offline: boolean;
  synced_at: ISODateString | null;
  /** Audit. */
  performed_by_user_id: UUID;
  performed_at: ISODateString;
  /** Optional arrival notes from reception. */
  notes: string | null;
}

export interface PerformCheckInInput {
  reservation_id: UUID;
  reservation_line_id?: UUID | null;
  /** Optional — server assigns a room if not provided. */
  room_id?: UUID | null;
  document_type?: string | null;
  document_number?: string | null;
  signature_data_url?: string | null;
  guarantee_type?: string | null;
  guarantee_amount?: string | null;
  guarantee_reference?: string | null;
  notes?: string | null;
}

/**
 * Back-compat alias — the original "CheckInReservationInput" tracked
 * audit metadata (`performed_at`, free-text `notes`). Kept so the
 * api-client compiles; consumers should migrate to
 * {@link PerformCheckInInput}.
 */
export interface CheckInReservationInput {
  performed_at: string;
  notes?: string | null;
}

export interface CheckInWithReservation extends CheckIn {
  reservation: Reservation;
  guest: Guest;
}

// ---- Check-out ---------------------------------------------------------

export interface CheckOut {
  id: UUID;
  reservation_id: UUID;
  reservation_line_id: UUID | null;
  establishment_id: UUID;
  guest_id: UUID;
  folio_id: UUID;
  /** Mini-bar check confirmation (Vol.1 §Module 14 — controlled by housekeeping). */
  minibar_checked: boolean;
  minibar_checked_by_user_id: UUID | null;
  /** Final balance before checkout. */
  final_balance: string;
  /** When the balance was settled (CDC §M30 split-invoice handling). */
  settled_via_payment_ids: UUID[];
  /** When the invoice was issued. */
  invoice_id: UUID | null;
  invoice_number: string | null;
  status: CheckOutStatus;
  terminal_id: UUID | null;
  performed_by_user_id: UUID;
  performed_at: ISODateString;
  notes: string | null;
}

export interface PerformCheckOutInput {
  reservation_id: UUID;
  reservation_line_id?: UUID | null;
  minibar_checked: boolean;
  /** One or more payments to settle the balance. */
  payments: Array<{
    payment_method_code: string;
    amount: string;
    provider_reference?: string | null;
  }>;
  notes?: string | null;
  /** If true, the guest leaves a comment — fed to the satisfaction module (M27). */
  satisfaction_comment?: string | null;
  satisfaction_score?: number | null;
}

// ---- Shift + Main courante (X2 — ADR-0013) ----------------------------

export type ShiftStatus = "OPENED" | "HANDOVER_REQUESTED" | "HANDOVERED" | "CLOSED";

export interface Shift {
  id: UUID;
  establishment_id: UUID;
  /** Department the shift belongs to (front-desk, housekeeping, etc.). */
  department_id: UUID | null;
  /** User who opened the shift. */
  opened_by_user_id: UUID;
  opened_at: ISODateString;
  /** When the shift was handed over to another user. */
  handed_over_at: ISODateString | null;
  handed_over_to_user_id: UUID | null;
  /** Free-form handover notes from outgoing → incoming. */
  handover_notes: string | null;
  /** When the shift was closed. */
  closed_at: ISODateString | null;
  closed_by_user_id: UUID | null;
  status: ShiftStatus;
  /** Cash-drawer snapshot if the shift controls a drawer (M31). */
  cash_drawer_id: UUID | null;
  opening_float: string | null;
  closing_balance_counted: string | null;
  /** Computed by server when the shift is closed. */
  closing_balance_theoretical: string | null;
  closing_variance: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface OpenShiftInput {
  department_id?: UUID | null;
  opening_float?: string | null;
  notes?: string | null;
}

export interface HandoverShiftInput {
  to_user_id: UUID;
  notes: string;
}

export interface CloseShiftInput {
  /** The cashier counts the drawer and reports the actual amount. */
  closing_balance_counted: string;
  notes?: string | null;
}

// ---- Main courante events ----------------------------------------------

export type MainCouranteEventKind =
  | "ARRIVAL"
  | "DEPARTURE"
  | "EARLY_CHECKIN"
  | "LATE_CHECKOUT"
  | "COMPLAINT"
  | "GESTURE"
  | "INCIDENT"
  | "BLACKLIST_HIT"
  | "VIP_ARRIVAL"
  | "MAINTENANCE_BLOCK"
  | "OTHER";

export interface MainCouranteEntry {
  id: UUID;
  shift_id: UUID;
  establishment_id: UUID;
  kind: MainCouranteEventKind;
  /** When the event happened (may differ from `recorded_at` if back-filled). */
  occurred_at: ISODateString;
  recorded_at: ISODateString;
  recorded_by_user_id: UUID;
  /** Optional reference to the resource the event is about. */
  reservation_id: UUID | null;
  guest_id: UUID | null;
  room_id: UUID | null;
  /** Free-form description (or auto-generated for known kinds). */
  description: string;
  /** True for entries the incoming shift must acknowledge. */
  requires_acknowledgement: boolean;
  acknowledged_at: ISODateString | null;
  acknowledged_by_user_id: UUID | null;
}

export interface RecordMainCouranteEntryInput {
  kind: MainCouranteEventKind;
  description: string;
  occurred_at?: ISODateString | null;
  reservation_id?: UUID | null;
  guest_id?: UUID | null;
  room_id?: UUID | null;
  requires_acknowledgement?: boolean;
}
