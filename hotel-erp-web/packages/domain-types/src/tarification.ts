/**
 * Module 8 — Tarification (moteur de calcul de prix).
 *
 * Chantier 28 (24 août 2026) — réécrit intégralement. Le fichier
 * portait deux définitions `RatePlan` contradictoires et un pan
 * entier de types (`Quote`, `QuoteLine`, `QuoteRoomCategory`,
 * `QuoteRequest`, `RatePlanRoomCategory`, l'ancien `DailyRate`) sans
 * aucun rapport avec ce que le serveur renvoie réellement — confirmé
 * par recherche exhaustive (zéro import hors ce fichier) avant
 * suppression. Les types ci-dessous sont alignés champ à champ sur
 * les ressources API réelles (`RatePlanResource`, `DailyRateResource`,
 * `YieldRuleResource`, `PromoCodeResource`, `FloorPriceResource`).
 *
 * Le devis de réservation (`ReservationQuote`/`ReservationQuoteRequest`)
 * vit dans `reservation.ts` — c'est M9 qui consomme M8, pas l'inverse.
 */

import type { ISODateString, UUID } from "./common";

// ---- Plan tarifaire (RatePlanResource) -----------------------------------

export type RatePlanType =
  | "PUBLIC"
  | "BAR"
  | "NEGOTIATED"
  | "CORPORATE"
  | "WEEKLY"
  | "MONTHLY";

/** M8-20/D-078 — remplace le mécanisme is_published/published_at, cassé. */
export type RatePlanStatus = "draft" | "active" | "archived";

export interface RatePlan {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  type: RatePlanType;
  type_label: string;
  /** Tarif de base par nuit, chaîne décimale exacte (ADR-0005) — jamais un nombre. */
  base_rate: string;
  currency: string;
  valid_from: string | null;
  valid_to: string | null;
  min_stay: number;
  max_stay: number;
  closed_to_arrival: boolean;
  closed_to_departure: boolean;
  min_advance_days: number;
  max_advance_days: number;
  restrictions: Record<string, unknown>;
  is_active: boolean;
  is_publicly_bookable: boolean;
  /** M8-20 (D-078). */
  status: RatePlanStatus;
  /** Dérivé de `status === "active"` — pour l'affichage simple. */
  is_published: boolean;
  description: string | null;
  /** M8-3/M8-21 (D-078) — visibilité par canal. */
  is_public: boolean;
  is_sellable_on_ota: boolean;
  /** M8-22 (D-078) — pension incluse. */
  includes_breakfast: boolean;
  /** M8-2 — obligatoires avant publication. */
  cancellation_policy_id: UUID | null;
  guarantee_policy_id: UUID | null;
  has_required_policies: boolean;
  room_categories: Array<{ id: UUID; name: string }>;
  room_category_count: number | null;
  daily_rate_count: number | null;
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
  deleted_at: ISODateString | null;
}

export interface CreateRatePlanInput {
  code: string;
  name: string;
  type: RatePlanType;
  base_rate: string;
  currency: string;
  valid_from: string;
  valid_to?: string | null;
  min_stay?: number;
  max_stay?: number;
  closed_to_arrival?: boolean;
  closed_to_departure?: boolean;
  min_advance_days?: number;
  max_advance_days?: number;
  room_category_ids: UUID[];
  description?: string | null;
  is_public?: boolean;
  is_sellable_on_ota?: boolean;
  includes_breakfast?: boolean;
  cancellation_policy_id?: UUID | null;
  guarantee_policy_id?: UUID | null;
}

/**
 * `code`, `type`, `currency` et `room_category_ids` sont immuables
 * (identité commerciale du tarif) — pas dans ce DTO. `status` non
 * plus : un tarif ne change de statut que via `publish`/`archive`.
 */
export type UpdateRatePlanInput = Partial<
  Omit<CreateRatePlanInput, "code" | "type" | "currency" | "room_category_ids">
>;

export interface ListRatePlansArgs {
  is_active?: boolean;
  type?: RatePlanType;
  status?: RatePlanStatus;
  per_page?: number;
}

// ---- Tarif journalier (override, DailyRateResource) ----------------------

export interface DailyRate {
  id: UUID;
  rate_plan_id: UUID;
  room_category_id: UUID;
  establishment_id: UUID;
  rate_date: string;
  /** Chaîne décimale exacte (ADR-0005). */
  price: string;
  currency: string;
  metadata: Record<string, unknown>;
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
}

export interface CreateDailyRateInput {
  room_category_id: UUID;
  rate_date: string;
  price: string;
  currency?: string;
  metadata?: Record<string, unknown>;
}

// ---- Prix plancher (M8-5/D-077, FloorPriceResource) -----------------------

export interface FloorPrice {
  id: UUID;
  establishment_id: UUID;
  room_category_id: UUID;
  /** `null` = valable toute l'année pour cette catégorie (D-077). */
  rate_period_id: UUID | null;
  floor_price: string;
  currency: string;
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
}

export interface CreateFloorPriceInput {
  room_category_id: UUID;
  rate_period_id?: UUID | null;
  floor_price: string;
  currency: string;
}

export interface ListFloorPricesArgs {
  room_category_id?: UUID;
}

// ---- Règle de rendement (M8-10/M8-11, YieldRuleResource) ------------------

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
  /** `null` = s'applique à toutes les catégories. */
  room_category_ids: UUID[] | null;
  condition: {
    kind: YieldConditionKind;
    threshold: string;
  };
  adjustment: {
    kind: YieldAdjustmentKind;
    value: string;
  };
  priority: number;
  is_active: boolean;
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
}

export interface CreateYieldRuleInput {
  name: string;
  condition_kind: YieldConditionKind;
  condition_threshold: string;
  adjustment_kind: YieldAdjustmentKind;
  adjustment_value: string;
  room_category_ids?: UUID[] | null;
  priority?: number;
  is_active?: boolean;
}

export interface ListYieldRulesArgs {
  is_active?: boolean;
}

// ---- Code promotionnel (M8-14/15, PromoCodeResource) ----------------------

export type PromoDiscountKind = "PERCENT" | "FIXED_AMOUNT";

export interface PromoCode {
  id: UUID;
  establishment_id: UUID;
  code: string;
  description: string | null;
  discount_kind: PromoDiscountKind;
  /** Pourcentage (0-100) ou montant fixe selon `discount_kind`. */
  discount_value: string;
  currency: string;
  min_nights: number;
  min_total: string | null;
  valid_from: string;
  valid_until: string;
  max_uses_per_booking: number | null;
  max_total_uses: number | null;
  current_uses: number;
  room_category_ids: UUID[] | null;
  rate_plan_ids: UUID[] | null;
  is_active: boolean;
  /** Dérivés côté serveur — évite de recalculer une règle métier à l'écran. */
  is_valid_now: boolean;
  has_quota_left: boolean;
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
}

export interface CreatePromoCodeInput {
  code: string;
  description?: string | null;
  discount_kind: PromoDiscountKind;
  discount_value: string;
  currency?: string;
  min_nights?: number;
  min_total?: string | null;
  valid_from: string;
  valid_until: string;
  max_uses_per_booking?: number | null;
  max_total_uses?: number | null;
  room_category_ids?: UUID[] | null;
  rate_plan_ids?: UUID[] | null;
  is_active?: boolean;
}

export type UpdatePromoCodeInput = Partial<Omit<CreatePromoCodeInput, "code">>;

export interface ListPromoCodesArgs {
  is_active?: boolean;
}
