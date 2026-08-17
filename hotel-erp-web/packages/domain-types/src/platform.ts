/**
 * Module 7 — SaaS Subscription (Platform admin view).
 *
 * **Aligned with the backend `PlanResource` / `SubscriptionResource`.**
 *
 * Key alignment decisions:
 *   - One Subscription is scoped to a single Group (SA-É1, D-007, SA-2 —
 *     corrigé le 11 août 2026 ; c'était l'établissement avant ce lot).
 *     A Group is the multi-establishment business entity that pays for
 *     the SaaS — never an establishment.
 *   - Plan price is stored as a single decimal with a `billing_period`
 *     enum (MONTHLY | YEARLY). The frontend displays the active period.
 *   - "Tenant" in the SaaS sense = `Group` in the operational sense.
 *     The frontend type is named `PlatformGroup` to avoid confusion
 *     with the operational TenantEntity (Module 24).
 */

import type { ISODateString, UUID } from "./common";

// ---- Plans ---------------------------------------------------------------

export type PlanBillingPeriod = "monthly" | "yearly";
export type PlanStatus = "active" | "archived";
export type PlanOveragePolicy = "block" | "charge";

export interface SaasPlan {
  id: UUID;
  code: string;
  name: string;
  description: string | null;
  status: PlanStatus;
  billing_period: PlanBillingPeriod;
  price: string;
  currency: string;
  included_notifications_per_period: number | null;
  included_storage_bytes: number | null;
  included_users: number | null;
  included_establishments: number | null;
  features: Record<string, boolean> | null;
  overage_policy: PlanOveragePolicy | null;
  overage_unit_price: string | null;
  trial_days: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateSaasPlanInput {
  code: string;
  name: string;
  description?: string | null;
  status?: PlanStatus;
  billing_period: PlanBillingPeriod;
  /** Numeric price (decimal). Sent as number, backend accepts numeric. */
  price: number;
  currency?: string;
  included_notifications_per_period?: number | null;
  included_storage_bytes?: number | null;
  included_users?: number | null;
  included_establishments?: number | null;
  features?: Record<string, boolean>;
  overage_policy?: PlanOveragePolicy;
  overage_unit_price?: string | null;
  trial_days?: number;
}

// ---- Subscriptions ---------------------------------------------------

export type SaasSubscriptionStatus = "trial" | "active" | "past_due" | "suspended" | "cancelled";

export interface SaasSubscription {
  id: UUID;
  plan_id: UUID;
  establishment_id: UUID;
  status: SaasSubscriptionStatus;
  trial_ends_at: ISODateString | null;
  current_period_starts_at: ISODateString | null;
  current_period_ends_at: ISODateString | null;
  suspended_at: ISODateString | null;
  suspension_reason: string | null;
  cancelled_at: ISODateString | null;
  pending_plan_id: UUID | null;
  pending_change_at: ISODateString | null;
  plan?: SaasPlan | null;
  pending_plan?: SaasPlan | null;
  /** Nom de l'établissement — évite d'afficher l'UUID brut à l'écran. */
  establishment_name?: string | null;
}

export interface ListPlatformSubscriptionsArgs {
  status?: SaasSubscriptionStatus;
  plan_id?: UUID;
  establishment_id?: UUID;
  page?: number;
  per_page?: number;
}

// ---- Groups (platform-side tenants) ----
// In operational terms, a "Tenant" in the SaaS sense = a Group
// (chaîne hôtelière). The backend Group model has no mrr/subscription
// fields — those are aggregated server-side by a /platform/groups
// endpoint that joins the Groups table with the active Subscriptions
// of its member Establishments.

export type GroupStatus = "active" | "suspended" | "archived";

export interface PlatformGroup {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string | null;
  status: GroupStatus;
  /** Server-computed from the Establishments table. */
  establishments_count: number;
  /** Server-computed: sum of active subscriptions across all
   *  Establishments in this Group. */
  mrr_eur: string;
  /** Server-computed. */
  primary_plan_code: string | null;
  primary_plan_name: string | null;
  primary_subscription_status: SaasSubscriptionStatus | null;
  primary_subscription_ends_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface ListPlatformGroupsArgs {
  status?: GroupStatus;
  search?: string;
  page?: number;
  per_page?: number;
}

// ---- Platform KPIs (computed server-side) -----------------------------

export interface PlatformKpis {
  active_tenants: number;
  mrr_eur: string;
  arr_eur: string;
  trial_conversions_30d: number;
  establishments_count: number;
  churn_rate_30d: number;
  subs_by_plan: Array<{ plan_code: string; plan_name: string; count: number }>;
  as_of: string;
}

export interface PlatformTenant {
  id: UUID;
  name: string;
  legal_name: string | null;
  country_code: string | null;
  timezone: string | null;
  currency: string | null;
  star_rating: number | null;
  category: string | null;
  status: "active" | "draft" | "paused" | "archived" | "pending_validation" | "rejected";
  validated_at: ISODateString | null;
  rejected_at: ISODateString | null;
  rejection_reason: string | null;
  group_id: UUID | null;
  group_name: string | null;
  subscription_status: SaasSubscriptionStatus | null;
  subscription_plan_code: string | null;
  subscription_plan_name: string | null;
  subscription_period_ends_at: ISODateString | null;
  plan: SaasPlan | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface ListPlatformTenantsArgs {
  status?: "active" | "draft" | "paused" | "archived" | "pending_validation" | "rejected";
  search?: string;
}
