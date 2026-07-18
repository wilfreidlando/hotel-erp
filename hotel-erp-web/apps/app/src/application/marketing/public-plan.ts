/**
 * Public-facing plan type + price formatter.
 *
 * Lives in a separate file from `fetch-plans.ts` (which is marked
 * `"server-only"`) so the pricing section (a client component with
 * a monthly/yearly toggle) can still import the type + formatter.
 */
import type { SubscriptionPlan } from "@hotel-erp/domain-types";

export interface PublicPlan extends SubscriptionPlan {
  /** Marketing copy — when the API doesn't carry a long description. */
  tagline: string;
  /** "Most popular" badge — derives from `sort_order === 20`. */
  isHighlighted: boolean;
}

/**
 * Human-readable plan name (handles starter/professional/enterprise
 * → starter → Starter) and a per-billing-period display price.
 */
export function formatPrice(plan: PublicPlan): {
  amount: string;
  period: string;
  yearlyHint: string | null;
} {
  const amount = (plan.price_cents / 100).toFixed(2);
  const currency = plan.currency;
  if (plan.interval === "yearly") {
    return {
      amount: `${amount} ${currency}`,
      period: "/ an",
      yearlyHint: null,
    };
  }
  // monthly — also show a hint for the yearly equivalent (-15%) so
  // users see the saving they would get on the annual plan.
  const yearlyEquivalent = ((plan.price_cents * 12 * 0.85) / 100).toFixed(0);
  return {
    amount: `${amount} ${currency}`,
    period: "/ mois",
    yearlyHint: `${yearlyEquivalent} ${currency} / an facturé annuellement (-15 %)`,
  };
}
