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

// ---- Module 8 — Tarification CRUD ---------------------------------------

/** Rate plan (commercial pricing strategy). */
export type RatePlanType =
  | "BAR"
  | "CORPORATE"
  | "PACKAGE"
  | "MEMBERSHIP"
  | "OTA"
  | "PROMOTIONAL"
  | "LONG_STAY"
  | "EARLY_BIRD";

export type RatePlanStatus = "draft" | "active" | "archived";

export interface RatePlan {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  description: string | null;
  type: RatePlanType;
  currency: string;
  is_public: boolean;
  is_sellable_on_ota: boolean;
  /** Cancellation policy id applied by default when this plan is selected. */
  cancellation_policy_id: UUID | null;
  /** Guarantee policy id applied by default when this plan is selected. */
  guarantee_policy_id: UUID | null;
  /** Breakfast included flag. */
  includes_breakfast: boolean;
  /** Minimum length of stay. */
  min_los: number;
  /** Maximum length of stay. */
  max_los: number | null;
  /** Booking window — how far in advance (days) this plan can be sold. */
  booking_window_days: number | null;
  status: RatePlanStatus;
  /** Room categories this plan applies to. */
  room_categories: Array<{ id: UUID; code: string; name: string }>;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateRatePlanInput {
  establishment_id: UUID;
  code: string;
  name: string;
  description?: string | null;
  type: RatePlanType;
  currency: string;
  is_public?: boolean;
  is_sellable_on_ota?: boolean;
  cancellation_policy_id?: UUID | null;
  guarantee_policy_id?: UUID | null;
  includes_breakfast?: boolean;
  min_los?: number;
  max_los?: number | null;
  booking_window_days?: number | null;
  room_category_ids?: UUID[];
}

export type UpdateRatePlanInput = Partial<Omit<CreateRatePlanInput, "establishment_id">>;

// ---- Daily rate override -----------------------------------------------

export type DailyRateRestriction =
  | "MIN_LOS"
  | "MAX_LOS"
  | "CLOSED_TO_ARRIVAL"
  | "CLOSED_TO_DEPARTURE"
  | "CLOSED";

export interface DailyRate {
  id: UUID;
  rate_plan_id: UUID;
  room_category_id: UUID;
  date: string;
  /** Base rate for this date (overrides the auto-computed base). */
  amount: string;
  /** Single-occupancy surcharge. */
  single_occupancy_surcharge: string | null;
  /** Extra adult surcharge per night. */
  extra_adult_rate: string | null;
  /** Extra child surcharge per night. */
  extra_child_rate: string | null;
  restrictions: DailyRateRestriction[];
  created_at: ISODateString;
}

export interface CreateDailyRateInput {
  rate_plan_id: UUID;
  room_category_id: UUID;
  date: string;
  amount: string;
  single_occupancy_surcharge?: string | null;
  extra_adult_rate?: string | null;
  extra_child_rate?: string | null;
  restrictions?: DailyRateRestriction[];
}

/** Bulk set payload used by `POST /rate-plans/{id}/daily-rates`. */
export interface SetBulkDailyRatesInput {
  room_category_id: UUID;
  rates: Array<{
    date: string;
    amount: string;
    restrictions?: DailyRateRestriction[];
  }>;
}

// ---- Yield rule (revenue management) ----------------------------------

export type YieldConditionKind =
  | "OCCUPANCY_ABOVE"
  | "OCCUPANCY_BELOW"
  | "DAYS_BEFORE_ARRIVAL_BELOW"
  | "DAYS_BEFORE_ARRIVAL_ABOVE"
  | "LOS_ABOVE";

export type YieldAdjustmentKind = "PERCENT_INCREASE" | "PERCENT_DECREASE" | "AMOUNT_INCREASE" | "AMOUNT_DECREASE";

export interface YieldRule {
  id: UUID;
  establishment_id: UUID;
  name: string;
  /** Optional scope — if null, applies to all room categories. */
  room_category_ids: UUID[];
  condition: {
    kind: YieldConditionKind;
    threshold: number;
  };
  adjustment: {
    kind: YieldAdjustmentKind;
    value: string;
  };
  /** Higher priority wins when several rules apply. */
  priority: number;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateYieldRuleInput {
  establishment_id: UUID;
  name: string;
  room_category_ids?: UUID[];
  condition: YieldRule["condition"];
  adjustment: YieldRule["adjustment"];
  priority?: number;
  is_active?: boolean;
}

// ---- Promo codes ------------------------------------------------------

export type PromoDiscountKind = "PERCENT" | "FIXED_AMOUNT";

export interface PromoCode {
  id: UUID;
  establishment_id: UUID;
  code: string;
  description: string | null;
  discount_kind: PromoDiscountKind;
  /** Discount value (percentage 0-100 OR fixed amount in currency). */
  discount_value: string;
  /** Currency for FIXED_AMOUNT promos. */
  currency: string;
  /** Minimum nights before applying. */
  min_nights: number;
  /** Minimum total before applying. */
  min_total: string | null;
  valid_from: string;
  valid_until: string;
  /** Max uses per booking (null = unlimited). */
  max_uses_per_booking: number | null;
  /** Max total uses across the lifetime (null = unlimited). */
  max_total_uses: number | null;
  /** How many times this code has been used so far. */
  current_uses: number;
  /** Restrict to specific room categories (empty = all). */
  room_category_ids: UUID[];
  /** Restrict to specific rate plans (empty = all). */
  rate_plan_ids: UUID[];
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreatePromoCodeInput {
  establishment_id: UUID;
  code: string;
  description?: string | null;
  discount_kind: PromoDiscountKind;
  discount_value: string;
  currency: string;
  min_nights?: number;
  min_total?: string | null;
  valid_from: string;
  valid_until: string;
  max_uses_per_booking?: number | null;
  max_total_uses?: number | null;
  room_category_ids?: UUID[];
  rate_plan_ids?: UUID[];
}

export type UpdatePromoCodeInput = Partial<Omit<CreatePromoCodeInput, "establishment_id">>;

// ---- Rate period (seasonality) ---------------------------------------

export type RatePeriodKind = "HIGH_SEASON" | "LOW_SEASON" | "SHOULDER" | "EVENT" | "HOLIDAY";

export interface RatePeriod {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  kind: RatePeriodKind;
  start_date: string;
  end_date: string;
  /** Multiplier applied on top of base rates (1.0 = no change). */
  multiplier: string;
  /** Optional priority — higher wins when periods overlap. */
  priority: number;
  color: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateRatePeriodInput {
  establishment_id: UUID;
  code: string;
  name: string;
  kind: RatePeriodKind;
  start_date: string;
  end_date: string;
  multiplier?: string;
  priority?: number;
  color?: string | null;
}

export type UpdateRatePeriodInput = Partial<Omit<CreateRatePeriodInput, "establishment_id">>;

// ---- Tax -------------------------------------------------------------

export type TaxKind = "VAT" | "CITY_TAX" | "SERVICE_FEE" | "TOURISM_FEE" | "OTHER";

export interface Tax {
  id: UUID;
  establishment_id: UUID;
  code: string;
  label: string;
  kind: TaxKind;
  /** Decimal rate (e.g. 0.20 for 20% VAT). */
  rate: string;
  is_inclusive: boolean;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateTaxInput {
  establishment_id: UUID;
  code: string;
  label: string;
  kind: TaxKind;
  rate: string;
  is_inclusive?: boolean;
  is_active?: boolean;
}

export type UpdateTaxInput = Partial<Omit<CreateTaxInput, "establishment_id">>;

// ---- List query types ------------------------------------------------

export interface ListRatePlansArgs {
  establishment_id?: UUID;
  type?: RatePlanType;
  status?: RatePlanStatus;
  search?: string;
  page?: number;
  per_page?: number;
}

export interface ListPromoCodesArgs {
  establishment_id?: UUID;
  is_active?: boolean;
  valid_at?: string;
  search?: string;
  page?: number;
  per_page?: number;
}

export interface ListRatePeriodsArgs {
  establishment_id?: UUID;
  kind?: RatePeriodKind;
  year?: number;
  page?: number;
  per_page?: number;
}

export interface ListTaxesArgs {
  establishment_id?: UUID;
  kind?: TaxKind;
  is_active?: boolean;
  page?: number;
  per_page?: number;
}

export interface ListYieldRulesArgs {
  establishment_id?: UUID;
  is_active?: boolean;
  page?: number;
  per_page?: number;
}
