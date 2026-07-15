/**
 * Module 7 — Subscription domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Subscription/`.
 */

import type { ISODateString, UUID } from "./common";

export type PlanInterval = "monthly" | "yearly";

export interface SubscriptionPlan {
  id: UUID;
  code: string;
  name: string;
  description: string | null;
  /** Price in cents to avoid float-rounding bugs in the UI. */
  price_cents: number;
  currency: string;
  interval: PlanInterval;
  max_establishments: number;
  max_rooms_per_establishment: number;
  max_users: number;
  features: string[];
  is_active: boolean;
  is_public: boolean;
  trial_days: number;
  sort_order: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type SubscriptionStatus =
  | "trialing"
  | "active"
  | "past_due"
  | "paused"
  | "canceled"
  | "expired";

export interface CurrentSubscription {
  id: UUID;
  plan_id: UUID;
  plan: SubscriptionPlan;
  status: SubscriptionStatus;
  trial_ends_at: ISODateString | null;
  current_period_start: ISODateString;
  current_period_end: ISODateString;
  cancel_at_period_end: boolean;
  canceled_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateSubscriptionInput = {
  plan_id: UUID;
  payment_method_id?: UUID | null;
  trial?: boolean;
};

export type ChangePlanInput = {
  plan_id: UUID;
  proration_behavior?: "create_prorations" | "none" | "always_invoice";
};

export type CancelSubscriptionInput = {
  at_period_end?: boolean;
  reason?: string;
};
