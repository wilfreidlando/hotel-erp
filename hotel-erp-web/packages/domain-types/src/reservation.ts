/**
 * Module 9 — Reservation aggregate.
 *
 * Mirrors `app/Http/Resources/Reservation/` on the backend.
 *
 * ## Single vs master/line (X5 — ADR-0013)
 *
 * A reservation is either:
 *   - **single**: one guest, one room, one folio.
 *   - **master**: a group booking with N rooms (`ReservationLine[]`).
 *
 * Master reservations are how we model allotments (M12), tour groups,
 * corporate blocks. Each line can either share the master's folio or
 * open its own.
 */

import type { ISODateString, UUID } from "./common";
import type { RoomCategory } from "./room-category";

export type ReservationStatus =
  | "DRAFT"
  | "PENDING"
  | "CONFIRMED"
  | "GUARANTEED"
  | "CHECKED_IN"
  | "CHECKED_OUT"
  | "CANCELLED"
  | "NO_SHOW";

export type ReservationSource =
  | "DIRECT"
  | "BOOKING_ENGINE"
  | "OTA"
  | "ALLOTMENT"
  | "WALK_IN"
  | "CORPORATE";

export type GuaranteeType =
  | "NONE"
  | "CREDIT_CARD_IMPRINT"
  | "PRE_AUTHORIZATION"
  | "BANK_TRANSFER"
  | "CASH_DEPOSIT";

export type GuaranteeStatus =
  | "PENDING"
  | "TAKEN"
  | "PARTIALLY_CAPTURED"
  | "CAPTURED"
  | "RELEASED"
  | "EXPIRED";

export interface ReservationGuestSummary {
  id: UUID;
  full_name: string;
  email: string | null;
  phone: string | null;
  is_vip: boolean;
  loyalty_tier: string | null;
}

export interface ReservationLine {
  id: UUID;
  reservation_id: UUID;
  room_id: UUID | null;
  room_category_id: UUID;
  guest_id: UUID | null;
  /** Per-night overrides. If null, the rate engine computes the price. */
  nightly_rate: string | null;
  /** Set when the room is physically assigned at check-in time. */
  assigned_room_id: UUID | null;
  /** True if this line carries its own folio on check-in (split billing). */
  has_own_folio: boolean;
  /** Optional — adult/child breakdown per line. */
  adults: number;
  children: number;
  notes: string | null;
}

export interface Reservation {
  id: UUID;
  establishment_id: UUID;
  /** Master reservations group multiple `ReservationLine` rows. */
  is_master: boolean;
  parent_reservation_id: UUID | null;
  /** Reference the guest knows (booking reference shown in confirmations). */
  reference: string;
  status: ReservationStatus;
  source: ReservationSource;
  /** When the guest checks in (planned). */
  check_in_date: string;
  /** When the guest checks out (planned). */
  check_out_date: string;
  /** Effective check-in timestamp — set by the CheckInCompleted event. */
  checked_in_at: ISODateString | null;
  checked_out_at: ISODateString | null;
  /** Number of nights, computed from check_in_date/check_out_date. */
  nights: number;
  /** Sum of nightly rates × nights, before taxes. */
  total_amount: string;
  /** ISO 4217. */
  currency: string;
  /** Primary guest (always populated, even for master reservations). */
  primary_guest: ReservationGuestSummary;
  /** Adults / children across the whole reservation (or just this line for single). */
  adults: number;
  children: number;
  /** Whether the primary guest is flagged blacklisted (M24). */
  is_blacklisted: boolean;
  /** True if no-show already applied (CDC §Module 14). */
  no_show_marked: boolean;
  /** Guarantee state. */
  guarantee: {
    type: GuaranteeType;
    status: GuaranteeStatus;
    amount: string | null;
    captured_at: ISODateString | null;
    released_at: ISODateString | null;
    expires_at: ISODateString | null;
  };
  /** Internal rate plan reference. */
  rate_plan_id: UUID | null;
  /** Cancellation policy in effect (M6). */
  cancellation_policy_id: UUID | null;
  /** Optional — corporate / agency account. */
  company_id: UUID | null;
  /** Lines — for single reservations there's exactly one. */
  lines: ReservationLine[];
  /** Free-text booking notes (e.g. "guest arrives after midnight"). */
  notes: string | null;
  /** True if this was a no-show (Vol.1 §Module 9 no-show handling). */
  is_no_show: boolean;
  /** Origin reference (OTA confirmation number, allotment code, etc.). */
  external_reference: string | null;
  /** Operational channel — for reporting by channel. */
  channel: string | null;
  /** Per Vol.3 — every offline-writeable row carries these. */
  created_offline: boolean;
  terminal_id: UUID | null;
  synced_at: ISODateString | null;
  lamport_seq: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateReservationInput {
  establishment_id: UUID;
  source?: ReservationSource;
  check_in_date: string;
  check_out_date: string;
  /** Primary guest details — server creates / merges the Guest record. */
  guest: {
    full_name: string;
    email?: string | null;
    phone?: string | null;
    /** Server uses email/phone to detect an existing guest (M24 dedupe). */
  };
  /** Required for single reservations; for master reservations pass one
   *  entry per room with the same primary_guest info. */
  lines: Array<{
    room_category_id: UUID;
    adults: number;
    children?: number;
    /** Per-night override; null = let the rate engine decide. */
    nightly_rate?: string | null;
    has_own_folio?: boolean;
    notes?: string | null;
  }>;
  rate_plan_id?: UUID | null;
  cancellation_policy_id?: UUID | null;
  company_id?: UUID | null;
  external_reference?: string | null;
  channel?: string | null;
  notes?: string | null;
  /** Server-issued idempotency key — protects against double-submit on retry. */
  idempotency_key: string;
}

export interface UpdateReservationInput {
  status?: ReservationStatus;
  notes?: string | null;
  cancellation_policy_id?: UUID | null;
}

export interface ListReservationsArgs {
  establishment_id?: UUID;
  guest_id?: UUID;
  status?: ReservationStatus | ReservationStatus[];
  source?: ReservationSource;
  check_in_from?: string;
  check_in_to?: string;
  reference?: string;
  /** True to include cancelled reservations; default false. */
  include_cancelled?: boolean;
  page?: number;
  per_page?: number;
}

export interface AvailabilityQuery {
  establishment_id: UUID;
  check_in_date: string;
  check_out_date: string;
  room_category_id?: UUID;
  adults?: number;
  children?: number;
}

export interface AvailabilityOffer {
  room_category: Pick<RoomCategory, "id" | "code" | "name" | "base_rate" | "currency">;
  available_count: number;
  total_nightly_rate: string;
  average_nightly_rate: string;
  restrictions: {
    min_los: number | null;
    max_los: number | null;
    closed_to_arrival: boolean;
    closed_to_departure: boolean;
  };
}

export interface AvailabilityResponse {
  check_in_date: string;
  check_out_date: string;
  nights: number;
  offers: AvailabilityOffer[];
}
