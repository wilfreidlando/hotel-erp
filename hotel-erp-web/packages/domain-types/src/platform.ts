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

// Chantier 15 (lot 7) — analytique plateforme filtrable par période
// (docs/... "tout ce qui est possible pour un éditeur pour mesurer
// si le produit se vend bien ou est bien utilisé").
export type PlatformAnalyticsPeriod = "30d" | "90d" | "ytd" | "1y" | "all";

export interface PlatformRevenueByCurrency {
  mrr: number;
  arr: number;
  active_subscriptions: number;
  invoiced_in_period: number;
}

export interface PlatformRevenueTrendPoint {
  month: string; // "YYYY-MM"
  by_currency: Record<string, number>;
}

export interface PlatformKpis {
  period: { from: string; to: string };
  revenue: {
    by_currency: Record<string, PlatformRevenueByCurrency>;
    trend: PlatformRevenueTrendPoint[];
  };
  subscriptions: {
    active_count: number;
    new_in_period: number;
    cancelled_in_period: number;
    trial_conversions_in_period: number;
    churn_rate_in_period: number;
    by_plan: Array<{ plan_code: string; plan_name: string; count: number }>;
    by_status: Array<{ status: string; count: number }>;
  };
  establishments: {
    active_count: number;
    new_in_period: number;
    by_status: Array<{ status: string; count: number }>;
  };
  groups: {
    active_count: number;
    new_in_period: number;
    top_by_revenue: Array<{ group_id: string; group_name: string; currency: string; invoiced_in_period: number }>;
  };
  usage: {
    by_metric: Array<{ metric: string; used: number; included: number }>;
  };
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
  group_id?: string;
}

// ---------------------------------------------------------------------------
// RBAC plateforme — rôles et permissions (D-046, ADR-0037)
// Même forme que côté groupe/établissement (RbacPermission, RbacRole
// générique) — un rôle personnalisé se compose librement (ajout ET
// retrait de permissions), aux trois périmètres.
// ---------------------------------------------------------------------------

export interface RbacPermission {
  id: UUID;
  slug: string;
  name: string;
  group: string;
  description: string;
  is_sensitive: boolean;
}

export interface PlatformRole {
  id: UUID;
  slug: string;
  scope: "platform";
  name: string;
  description: string | null;
  is_custom: boolean;
  is_system: boolean;
  /** ADR-0059/D-076 — uniquement le rôle admin plateforme (super_admin). */
  is_protected: boolean;
  priority: number;
  permissions_count?: number;
  permissions?: RbacPermission[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreatePlatformRoleInput {
  name: string;
  description?: string | null;
  priority?: number;
  /** Slug d'un rôle catalogue dont hériter les permissions. */
  base_on_slug?: string | null;
  /** Composition libre à la création (D-046). */
  add_permissions?: string[];
  remove_permissions?: string[];
}

export interface UpdatePlatformRolePermissionsInput {
  /** Permissions à ajouter au rôle. */
  add?: string[];
  /** Permissions à retirer. */
  remove?: string[];
}

// ---------------------------------------------------------------------------
// Détail groupe (pour /platform/groups/[id])
// ---------------------------------------------------------------------------

export interface PlatformGroupMetrics {
  establishments_count: number;
  users_count: number;
  rooms_count: number;
  open_support_tickets: number;
  revenue_last_30d: string;
  mrr: string;
}

export interface PlatformGroupEstablishmentSummary {
  id: UUID;
  name: string;
  country_code: string | null;
  status: string;
  rooms_count: number;
  star_rating: number | null;
  category: string | null;
  validated_at: ISODateString | null;
}

export interface PlatformGroupMember {
  user_id: UUID;
  name: string;
  email: string;
  role_slug: string;
  joined_at: ISODateString | null;
}

export interface PlatformGroupDetail {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string | null;
  status: GroupStatus;
  created_at: ISODateString;
  updated_at: ISODateString;
  current_subscription: SaasSubscription | null;
  metrics: PlatformGroupMetrics;
  establishments: PlatformGroupEstablishmentSummary[];
  members: PlatformGroupMember[];
  recent_invoices: SubscriptionInvoice[];
}

// ---------------------------------------------------------------------------
// Détail établissement (pour /platform/tenants/[id])
// ---------------------------------------------------------------------------

export interface PlatformEstablishmentMetrics {
  rooms_total: number;
  rooms_occupied: number;
  rooms_vacant_clean: number;
  rooms_blocked: number;
  occupancy_pct: number;
  active_users: number;
}

export interface PlatformEstablishmentDetail {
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
  current_subscription: {
    id: UUID;
    status: SaasSubscriptionStatus;
    mrr: string;
    currency: string;
    current_period_starts_at: ISODateString | null;
    current_period_ends_at: ISODateString | null;
    days_until_renewal: number | null;
  } | null;
  plan: SaasPlan | null;
  metrics: PlatformEstablishmentMetrics;
  created_at: ISODateString;
  updated_at: ISODateString;
}

// ---------------------------------------------------------------------------
// Détail ticket support (pour /platform/support/tickets/[id])
// ---------------------------------------------------------------------------

export type PlatformSupportTicketCategory = "bug" | "question" | "billing" | "feature_request" | "onboarding" | "other";
export type PlatformSupportTicketPriority = "low" | "normal" | "high" | "urgent";
export type PlatformSupportTicketStatus = "open" | "in_progress" | "waiting_customer" | "resolved" | "closed";

export interface SupportTicketMessage {
  id: UUID;
  author_user_id: UUID;
  author_kind: "customer" | "vendor";
  body: string;
  is_internal_note: boolean;
  created_at: ISODateString;
}

export interface PlatformSupportTicketDetail {
  id: UUID;
  group_id: UUID;
  establishment_id: UUID | null;
  created_by_user_id: UUID;
  created_by: { id: UUID; name: string; email: string } | null;
  assigned_to_user_id: UUID | null;
  subject: string;
  category: PlatformSupportTicketCategory | null;
  category_label: string | null;
  status: PlatformSupportTicketStatus | null;
  status_label: string | null;
  priority: PlatformSupportTicketPriority | null;
  priority_label: string | null;
  first_response_at: ISODateString | null;
  resolved_at: ISODateString | null;
  closed_at: ISODateString | null;
  last_message_at: ISODateString | null;
  first_response_sla_breached: boolean;
  messages: SupportTicketMessage[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

// ---------------------------------------------------------------------------
// Facturation SaaS — cycle complet (D-046, chantier 15 lot 6)
// ---------------------------------------------------------------------------

export type SubscriptionInvoiceStatus = "pending" | "paid" | "overdue" | "void";

export interface SubscriptionInvoiceLineItem {
  label: string;
  quantity: number;
  unit_price: string | number;
  amount: string | number;
}

export interface SubscriptionInvoiceCreditNote {
  id: UUID;
  number: string;
  reason: string;
  amount: string;
  currency: string;
  issued_at: ISODateString;
}

export interface SubscriptionInvoice {
  id: UUID;
  number: string;
  subscription_id: UUID;
  group_id: UUID | null;
  group_name: string | null;
  plan_name: string | null;
  period_start: string;
  period_end: string;
  subtotal: string;
  tax: string;
  total: string;
  currency: string;
  status: SubscriptionInvoiceStatus;
  issued_at: ISODateString | null;
  due_at: ISODateString | null;
  paid_at: ISODateString | null;
  payment_method: string | null;
  line_items: SubscriptionInvoiceLineItem[] | null;
  credit_notes?: SubscriptionInvoiceCreditNote[];
}

export interface ListSubscriptionInvoicesArgs {
  status?: SubscriptionInvoiceStatus;
  group_id?: string;
}
