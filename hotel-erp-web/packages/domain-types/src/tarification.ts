/**
 * Module 8 — Tarification (pricing engine).
 *
 * The pricing engine combines:
 *   - A `RatePlan` (commercial pricing strategy: BAR, corporate, package...)
 *   - A `RatePeriod` (season: high, low, shoulder)
 *   - `DailyRate` overrides per date / per room category
 *   - `Tax` rules (M6)
 *   - `CancellationPolicy`, `GuaranteePolicy`, `NoShowPolicy` (M6)
 *   - Length-of-stay (LOS) discounts
 *   - Per-guest-type pricing (adult, child, extra bed)
 *
 * The `PricingEngine` is the **single source of truth** for "what
 * does this stay cost?". Reservation, Booking Engine, Channel Manager
 * and POS all call into it.
 */

import type { ISODateString, UUID } from "./common";
import type { RoomBedType, SmokingPolicy, ViewType } from "./room";

export type RatePlanType =
  | "BAR" // Best Available Rate
  | "CORPORATE"
  | "PACKAGE"
  | "MEMBERSHIP"
  | "OTA"
  | "PROMOTIONAL"
  | "LONG_STAY"
  | "EARLY_BIRD";

export type PricingRule = "PER_NIGHT" | "PER_STAY" | "PER_PERSON";

export type RestrictionType =
  | "MIN_LOS" // Minimum length of stay
  | "MAX_LOS" // Maximum length of stay
  | "CLOSED_TO_ARRIVAL"
  | "CLOSED_TO_DEPARTURE"
  | "CLOSED";

export interface RatePlan {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  description: string | null;
  type: RatePlanType;
  currency: string;
  /** True if this plan is publicly visible (booking engine). */
  is_public: boolean;
  /** True if the plan is sold via OTA channels. */
  is_ota: boolean;
  /** Membership tier required (e.g. Gold members only). */
  required_loyalty_tier: string | null;
  /** Cancellation policy in effect (M6 PolicyType = cancellation). */
  cancellation_policy_id: UUID | null;
  /** Guarantee policy in effect (M6 PolicyType = guarantee). */
  guarantee_policy_id: UUID | null;
  /** Sold per room or per person. */
  pricing_rule: PricingRule;
  /** Meal plan included (BB, HB, FB, AI). */
  meal_plan: "RO" | "BB" | "HB" | "FB" | "AI" | null;
  /** Free-form conditions (e.g. "non-refundable", "book 7 days in advance"). */
  conditions: Record<string, unknown> | null;
  /** Sorted display order. */
  sort_order: number;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface RatePlanRoomCategory {
  rate_plan_id: UUID;
  room_category_id: UUID;
  /** Base nightly rate for this plan × category. */
  base_rate: string;
  /** Extra-person surcharge. */
  extra_person_rate: string;
  /** Child rate (per age range). */
  child_rates: Array<{ age_from: number; age_to: number; rate: string }>;
  /** LOS discount tiers (e.g. -10% for 7+ nights, -15% for 14+). */
  los_discounts: Array<{ min_nights: number; percent_off: number }>;
  /** Earliest bookable date offset (e.g. 30 days before arrival). */
  bookable_from_days: number | null;
  /** Latest bookable date offset (e.g. 365 days before arrival). */
  bookable_until_days: number | null;
}

export interface RatePeriod {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  description: string | null;
  /** Inclusive — both dates belong to the period. */
  start_date: string;
  end_date: string;
  /** Display colour for the rate calendar UI. */
  color: string | null;
  /** Priority when two periods overlap — higher wins. */
  priority: number;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface DailyRate {
  id: UUID;
  rate_plan_id: UUID;
  rate_plan_room_category_id: UUID | null;
  room_category_id: UUID;
  date: string;
  /** Override of the base rate for this date. */
  rate: string;
  /** Override of the available inventory. Null = uncapped. */
  available_rooms: number | null;
  /** Minimum stay override (null = inherit from plan). */
  min_los: number | null;
  /** Maximum stay override. */
  max_los: number | null;
  /** Closed to arrival on this date. */
  closed_to_arrival: boolean;
  /** Closed to departure on this date. */
  closed_to_departure: boolean;
  notes: string | null;
}

export interface RateRestriction {
  id: UUID;
  rate_plan_id: UUID;
  restriction_type: RestrictionType;
  /** Date range the restriction applies to (inclusive). */
  start_date: string;
  end_date: string;
  /** For MIN_LOS / MAX_LOS — the actual limit value. */
  value: number | null;
}

export interface Tax {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  /** Percentage (e.g. 20.00 for 20% TVA). */
  rate: string;
  /** ISO 4217 — what currency this tax applies to. */
  currency: string;
  /** Whether the tax is included in the displayed price (true) or added (false). */
  is_inclusive: boolean;
  /** What type of charge this tax applies to (ROOM, FNB, SPA, ...). */
  applies_to: "ROOM" | "FNB" | "SPA" | "ALL" | "EXTRA";
  /** E.g. `VAT`, `CITY_TAX`, `TOURISM_TAX`. */
  type: string;
  is_active: boolean;
  effective_from: string | null;
  effective_to: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

// ---- Quote (Pricing engine output) --------------------------------------

export interface QuoteLine {
  date: string;
  rate_plan_id: UUID;
  room_category_id: UUID;
  base_rate: string;
  /** LOS discount applied on this date. */
  los_discount_percent: number | null;
  /** Per-person breakdown for this date. */
  adults: number;
  children: number;
  adult_rate: string;
  child_rate: string;
  subtotal: string;
  /** Tax lines applied to this date. */
  taxes: Array<{ code: string; name: string; rate: string; amount: string; is_inclusive: boolean }>;
}

export interface QuoteRoomCategory {
  room_category_id: UUID;
  rate_plan_id: UUID;
  room_category_code: string;
  room_category_name: string;
  currency: string;
  lines: QuoteLine[];
  subtotal: string;
  tax_total: string;
  total: string;
}

export interface Quote {
  establishment_id: UUID;
  check_in_date: string;
  check_out_date: string;
  nights: number;
  adults: number;
  children: number;
  /** Per room category, the best quote (the engine returns one per
   *  applicable plan × category combination, ordered by price). */
  offers: QuoteRoomCategory[];
  /** Best (cheapest or most-relevant) offer for the default channel. */
  best_offer: QuoteRoomCategory | null;
  /** Cancellation policy snapshot — taken at quote time. */
  cancellation_policy: {
    id: UUID;
    code: string;
    name: string;
    free_cancellation_until: string | null;
    penalty_schedule: Array<{ from_date: string; penalty_type: string; penalty_value: string }>;
  } | null;
  /** Promise — server-side id for the quote, used by CreateReservation. */
  quote_token: string;
  /** Quote validity in seconds — after this the server may recompute. */
  valid_for_seconds: number;
  expires_at: ISODateString;
}

export interface QuoteRequest {
  establishment_id: UUID;
  check_in_date: string;
  check_out_date: string;
  adults: number;
  children: number;
  room_category_id?: UUID | null;
  rate_plan_id?: UUID | null;
  /** Optional — restrict to plans that match this loyalty tier. */
  loyalty_tier?: string | null;
  /** Optional — restrict to plans with this meal plan included. */
  meal_plan?: RatePlan["meal_plan"];
  /** Optional — return offers whose total fits within this budget. */
  max_total?: string | null;
}

// ---- Backwards compat for room types referenced in offers ----------------
export type { RoomBedType, SmokingPolicy, ViewType };
