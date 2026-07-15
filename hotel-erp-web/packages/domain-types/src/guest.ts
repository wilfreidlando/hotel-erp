/**
 * Module 24 — CRM / Customer Data Platform (CDP).
 *
 * The `Guest` is the long-lived identity that survives every stay.
 * The `Reservation.primary_guest` references a `Guest`. A guest can
 * have many reservations, preferences, blacklist statuses, loyalty
 * accounts (M26), and a denormalised profile (X7 — ADR-0013).
 */

import type { ISODateString, UUID } from "./common";

export type GuestType = "INDIVIDUAL" | "CORPORATE" | "AGENCY";

export type LoyaltyTier =
  | "NONE"
  | "BRONZE"
  | "SILVER"
  | "GOLD"
  | "PLATINUM"
  | "DIAMOND";

export type BlacklistStatus = "ACTIVE" | "LIFTED";

export type BlacklistReason =
  | "DAMAGE"
  | "NON_PAYMENT"
  | "FRAUD"
  | "MISCONDUCT"
  | "POLICE"
  | "OTHER";

export interface GuestAddress {
  street: string | null;
  city: string | null;
  postal_code: string | null;
  country_code: string | null;
  region: string | null;
}

export interface Guest {
  id: UUID;
  establishment_id: UUID | null;
  type: GuestType;
  /** For corporate / agency, the company name; for individual, last name. */
  last_name: string;
  /** For individual, first name. Empty for corporate. */
  first_name: string | null;
  /** ISO 639-1 + optional region (e.g. fr-FR). */
  preferred_language: string | null;
  email: string | null;
  phone: string | null;
  nationality_country_code: string | null;
  document_type: string | null;
  document_number_encrypted: string | null;
  /** Last 4 of the document number — for display when the full is encrypted. */
  document_last4: string | null;
  date_of_birth: string | null;
  vip: boolean;
  /** CDP-computed loyalty tier. */
  loyalty_tier: LoyaltyTier;
  loyalty_points: number;
  /** CDP-computed rollups (X7). Updated by event listeners. */
  total_stays: number;
  total_revenue: string;
  total_nights: number;
  average_lead_time_days: number;
  last_stay_at: ISODateString | null;
  /** Most-frequent room category in their history. */
  preferred_room_category_id: UUID | null;
  preferred_floor: number | null;
  /** Number of complaints / incidents in history. */
  incident_count: number;
  /** Whether the guest is currently blacklisted (computed from BlacklistStatus). */
  is_blacklisted: boolean;
  /** RGPD consent flags — `true` means explicit opt-in, required for M38. */
  consents: {
    marketing_email: boolean;
    marketing_sms: boolean;
    marketing_whatsapp: boolean;
    data_processing: boolean;
    consent_updated_at: ISODateString | null;
  };
  /** RGPD right-to-be-forgotten status. */
  anonymized_at: ISODateString | null;
  /** Free-form notes (NOT for PII — use the dedicated fields). */
  notes: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateGuestInput {
  type?: GuestType;
  first_name?: string | null;
  last_name: string;
  email?: string | null;
  phone?: string | null;
  preferred_language?: string | null;
  nationality_country_code?: string | null;
  date_of_birth?: string | null;
  document_type?: string | null;
  /** Plain — encrypted at rest by the backend. */
  document_number?: string | null;
  vip?: boolean;
}

export interface UpdateGuestInput {
  first_name?: string | null;
  last_name?: string | null;
  email?: string | null;
  phone?: string | null;
  preferred_language?: string | null;
  nationality_country_code?: string | null;
  date_of_birth?: string | null;
  vip?: boolean;
  notes?: string | null;
}

/** Result of a guest dedupe check (called before CreateGuest). */
export interface GuestMatch {
  guest: Guest;
  /** Score 0..1 — 1 = exact match on email/phone, lower = fuzzy. */
  score: number;
  /** Which fields matched. */
  matched_on: Array<"email" | "phone" | "last_name" | "document_last4">;
}

// ---- Preferences (M25) -------------------------------------------------

export type PreferenceCategory =
  | "BEDDING" // pillow type, mattress firmness
  | "ROOM" // floor, view, connecting rooms
  | "BEVERAGE" // welcome drink, coffee
  | "FOOD" // dietary restrictions
  | "AMENITIES" // extra towels, toiletries
  | "MISC";

export type PreferenceOrigin = "DECLARED" | "OBSERVED";

export interface GuestPreference {
  id: UUID;
  guest_id: UUID;
  category: PreferenceCategory;
  /** Code — stable per category. Examples: `BEDDING.FIRM_PILLOW`, `ROOM.HIGH_FLOOR`. */
  code: string;
  /** Free-form value if the code is generic. */
  value: string | null;
  origin: PreferenceOrigin;
  /** When the preference was last observed (CDP loop). */
  observed_at: ISODateString | null;
  created_at: ISODateString;
}

// ---- Blacklist ---------------------------------------------------------

export interface BlacklistEntry {
  id: UUID;
  guest_id: UUID;
  status: BlacklistStatus;
  reason: BlacklistReason;
  /** Free-text description of the incident. */
  description: string | null;
  /** Estimated financial impact (for non-payment cases). */
  estimated_impact: string | null;
  reported_by_user_id: UUID;
  /** Set when the entry is lifted. */
  lifted_at: ISODateString | null;
  lifted_by_user_id: UUID | null;
  lift_reason: string | null;
  created_at: ISODateString;
}
