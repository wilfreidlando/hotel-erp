/**
 * Server-side fetch for the public plan catalog.
 *
 * Used by the marketing landing page (and `/signup` in the next
 * sprint). Returns whatever the API exposes at
 * `/api/v1/subscription/plans`, with a 5-minute revalidation
 * window, and a static fallback if the API is unreachable.
 *
 * Why a fallback?  The landing page is a Server Component. If the
 * Laravel API is cold-starting or the docker stack is down, we
 * still want a usable page — pricing must NEVER be empty, it's the
 * conversion surface.
 */
import "server-only";
import { headers } from "next/headers";
import type { PaginatedResult, SubscriptionPlan } from "@hotel-erp/domain-types";
import type { PublicPlan } from "./public-plan";

export type { PublicPlan };
export { formatPrice } from "./public-plan";

/** The 3 plans always present in the PlatformSeeder (Vol.1 §Module 7). */
const FALLBACK_PLANS: SubscriptionPlan[] = [
  {
    id: "00000000-0000-0000-0000-000000000001",
    code: "starter",
    name: "Starter",
    description:
      "L'essentiel pour démarrer : 1 hôtel, 5 utilisateurs, les modules opérationnels au quotidien.",
    status: "active",
    price: "99.00",
    currency: "EUR",
    billing_period: "monthly",
    included_notifications_per_period: 500,
    included_storage_bytes: 5_000_000_000,
    included_users: 5,
    included_establishments: 1,
    overage_policy: "block",
    overage_unit_price: "0",
    features: [
      "housekeeping",
      "maintenance",
      "reservations",
      "billing",
      "pos",
      "pricing",
      "mobile_app",
      "email_support",
    ],
    is_public: true,
    trial_days: 14,
    sort_order: 10,
  },
  {
    id: "00000000-0000-0000-0000-000000000002",
    code: "professional",
    name: "Professional",
    description:
      "Pour les établissements ambitieux : jusqu'à 5 hôtels, yield management, channel manager, SSO.",
    status: "active",
    price: "349.00",
    currency: "EUR",
    billing_period: "monthly",
    included_notifications_per_period: 5000,
    included_storage_bytes: 50_000_000_000,
    included_users: 25,
    included_establishments: 5,
    overage_policy: "charge",
    overage_unit_price: "0.01",
    features: [
      "housekeeping",
      "maintenance",
      "reservations",
      "billing",
      "pos",
      "pricing",
      "yield_rules",
      "channel_manager",
      "promo_codes",
      "advanced_reports",
      "sso",
      "priority_support",
    ],
    is_public: true,
    trial_days: 21,
    sort_order: 20,
  },
  {
    id: "00000000-0000-0000-0000-000000000003",
    code: "enterprise",
    name: "Enterprise",
    description:
      "Pour les groupes hôteliers : établissements illimités, SLA 24/7, support dédié, audit export.",
    status: "active",
    price: "4990.00",
    currency: "EUR",
    billing_period: "yearly",
    included_notifications_per_period: 50_000,
    included_storage_bytes: 500_000_000_000,
    included_users: 200,
    included_establishments: 50,
    overage_policy: "charge",
    overage_unit_price: "0.01",
    features: [
      "housekeeping",
      "maintenance",
      "reservations",
      "billing",
      "pos",
      "pricing",
      "yield_rules",
      "channel_manager",
      "promo_codes",
      "advanced_reports",
      "sso",
      "sla_24_7",
      "dedicated_support",
      "audit_export",
      "custom_integrations",
    ],
    is_public: true,
    trial_days: 30,
    sort_order: 30,
  },
];

const TAGLINES: Record<string, string> = {
  starter: "Pour démarrer — 1 hôtel, 5 utilisateurs, tous les modules essentiels.",
  professional: "Le plus populaire — jusqu'à 5 hôtels, yield + channel manager, SSO inclus.",
  enterprise: "Sur-mesure — hôtels illimités, SLA 24/7, support dédié, intégrations custom.",
};

/**
 * Fetch the public plan list from the API, falling back to a
 * static list (matching the PlatformSeeder) on any error.
 */
export async function fetchPublicPlans(): Promise<PublicPlan[]> {
  try {
    const h = await headers();
    const proto = h.get("x-forwarded-proto") ?? "http";
    const host = h.get("host");
    if (!host) {
      return decoratePlans(FALLBACK_PLANS);
    }
    const url = `${proto}://${host}/api/v1/subscription/plans`;
    const res = await fetch(url, {
      headers: { Accept: "application/json" },
      next: { revalidate: 300 }, // 5 min — pricing changes are rare
    });
    if (!res.ok) {
      return decoratePlans(FALLBACK_PLANS);
    }
    const payload = (await res.json().catch(() => null)) as
      | PaginatedResult<SubscriptionPlan>
      | { data?: SubscriptionPlan[] }
      | null;
    const raw = extractList(payload);
    if (raw.length === 0) {
      return decoratePlans(FALLBACK_PLANS);
    }
    return decoratePlans(raw.filter((p) => p.is_public !== false));
  } catch {
    return decoratePlans(FALLBACK_PLANS);
  }
}

function extractList(
  payload: PaginatedResult<SubscriptionPlan> | { data?: SubscriptionPlan[] } | null,
): SubscriptionPlan[] {
  if (!payload) return [];
  // PaginatedResult (the new shape): { data: [...], meta: { next_cursor, has_more } }
  // The SubscriptionClient returns PaginatedResult<SubscriptionPlan>.
  const maybeList = (payload as { data?: unknown }).data;
  if (Array.isArray(maybeList)) {
    return maybeList as SubscriptionPlan[];
  }
  return [];
}

function decoratePlan(plan: SubscriptionPlan): PublicPlan {
  return {
    ...plan,
    tagline: TAGLINES[plan.code] ?? plan.description ?? "",
    isHighlighted: plan.code === "professional",
  };
}

function decoratePlans(plans: SubscriptionPlan[]): PublicPlan[] {
  return plans
    .slice()
    .sort((a, b) => a.sort_order - b.sort_order)
    .map(decoratePlan);
}
