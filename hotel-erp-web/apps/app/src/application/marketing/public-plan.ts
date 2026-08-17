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
  // `price` est un décimal Laravel sérialisé en chaîne (12,2) — jamais
  // un nombre de centimes, contrairement à ce que ce fichier supposait.
  const price = Number(plan.price);
  const amount = price.toFixed(2);
  const currency = plan.currency;
  if (plan.billing_period === "yearly") {
    return {
      amount: `${amount} ${currency}`,
      period: "/ an",
      yearlyHint: null,
    };
  }
  // monthly — also show a hint for the yearly equivalent (-15%) so
  // users see the saving they would get on the annual plan.
  const yearlyEquivalent = (price * 12 * 0.85).toFixed(0);
  return {
    amount: `${amount} ${currency}`,
    period: "/ mois",
    yearlyHint: `${yearlyEquivalent} ${currency} / an facturé annuellement (-15 %)`,
  };
}
