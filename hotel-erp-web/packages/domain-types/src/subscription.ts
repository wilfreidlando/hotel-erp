/**
 * Module 7 — Subscription domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Subscription/`.
 */

import type { ISODateString, UUID } from "./common";
import type { PlanBillingPeriod, PlanOveragePolicy, PlanStatus } from "./platform";

/** Mirrors `PlanResource` (hotel-erp-api) exactly — pas de champ inventé.
 *  Même trio de types que `SaasPlan` (platform.ts) — la vue plateforme
 *  et la vue établissement/groupe lisent la même ressource backend. */
export interface SubscriptionPlan {
  id: UUID;
  code: string;
  name: string;
  description: string | null;
  status: PlanStatus;
  billing_period: PlanBillingPeriod;
  /** Décimal sérialisé en chaîne par Laravel (`price`, 12,2) — pas un nombre JS. */
  price: string;
  currency: string;
  included_notifications_per_period: number;
  included_storage_bytes: number;
  included_users: number;
  included_establishments: number;
  overage_policy: PlanOveragePolicy;
  overage_unit_price: string;
  features: string[] | Record<string, boolean> | null;
  trial_days: number;
  is_public: boolean;
  sort_order: number;
}

/** Mirrors `SubscriptionResource` (hotel-erp-api) — une souscription par GROUPE (SA-É1, D-007, SA-2). */
export type SubscriptionStatus = "trialing" | "active" | "suspended" | "cancelled";

export interface CurrentSubscription {
  id: UUID;
  plan_id: UUID;
  group_id: UUID;
  status: SubscriptionStatus;
  trial_ends_at: ISODateString | null;
  current_period_starts_at: ISODateString | null;
  current_period_ends_at: ISODateString | null;
  suspended_at: ISODateString | null;
  suspension_reason: string | null;
  cancelled_at: ISODateString | null;
  pending_plan_id: UUID | null;
  pending_change_at: ISODateString | null;
  plan?: SubscriptionPlan;
  pending_plan?: SubscriptionPlan | null;
  group_name?: string;
}
