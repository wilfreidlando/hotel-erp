"use client";

import * as React from "react";
import { Check, Minus, Sparkles } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Button, Badge } from "@/presentation/primitives";
import { formatPrice, type PublicPlan } from "@/application/marketing/public-plan";

/**
 * Pricing — Sprint Polish Marketing.
 *
 * 3 plan cards on top + a feature-by-feature comparison table
 * below. The table is the conversion accelerator: a hotelier
 * scanning the 30-row matrix knows in 5 seconds whether Pro
 * is worth it. The Pro card is highlighted (larger, gold
 * accent, "Le plus populaire" pill).
 */
export function PricingSection({ plans }: { plans: PublicPlan[] }) {
  const [yearly, setYearly] = React.useState(false);

  return (
    <section id="pricing" className="bg-canvas-subtle/40 py-24">
      <div className="mx-auto max-w-7xl px-6">
        <header className="mx-auto max-w-2xl text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
            Tarification
          </p>
          <h2 className="mt-3 font-display text-display-lg text-ink-900">
            Un plan adapté à chaque étape de votre croissance.
          </h2>
          <p className="mt-4 text-base text-ink-500">
            Pas de frais cachés, pas d&apos;engagement minimum. Changez ou
            annulez à tout moment, en un clic.
          </p>

          <div className="mt-8 inline-flex items-center gap-2 rounded-full border border-ink-200 bg-canvas p-1">
            <button
              type="button"
              onClick={() => setYearly(false)}
              className={cn(
                "h-8 rounded-full px-4 text-xs font-medium transition-colors",
                !yearly
                  ? "bg-ink-950 text-ivory shadow-soft"
                  : "text-ink-500 hover:text-ink-900",
              )}
            >
              Mensuel
            </button>
            <button
              type="button"
              onClick={() => setYearly(true)}
              className={cn(
                "h-8 rounded-full px-4 text-xs font-medium transition-colors",
                yearly
                  ? "bg-ink-950 text-ivory shadow-soft"
                  : "text-ink-500 hover:text-ink-900",
              )}
            >
              Annuel{" "}
              <span className="ml-1 rounded-full bg-gold-100 px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-wider text-gold-800">
                -15 %
              </span>
            </button>
          </div>
        </header>

        <div className="mt-14 grid grid-cols-1 gap-6 md:grid-cols-3">
          {plans.map((plan) => (
            <PlanCard key={plan.id} plan={plan} yearly={yearly} />
          ))}
        </div>

        {/* Comparison table */}
        <ComparisonTable plans={plans} />
      </div>
    </section>
  );
}

function PlanCard({
  plan,
  yearly,
}: {
  plan: PublicPlan;
  yearly: boolean;
}) {
  const highlighted = plan.isHighlighted;
  const fmt = formatPrice(plan);
  const display =
    yearly && plan.interval === "monthly"
      ? {
          amount: Math.round((plan.price_cents * 12 * 0.85) / 100).toString(),
          currency: plan.currency,
          period: "/ an",
        }
      : {
          amount: (plan.price_cents / 100).toFixed(
            plan.interval === "yearly" ? 0 : 2,
          ),
          currency: plan.currency,
          period: fmt.period,
        };

  return (
    <article
      className={cn(
        "relative flex flex-col rounded-2xl border bg-canvas p-7 transition-shadow",
        highlighted
          ? "border-gold-500 shadow-elevated ring-1 ring-gold-500/30 lg:scale-[1.02]"
          : "border-ink-100 shadow-soft",
      )}
    >
      {highlighted && (
        <span className="absolute -top-3 left-1/2 inline-flex -translate-x-1/2 items-center gap-1 rounded-full bg-ink-950 px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-gold-300">
          <Sparkles className="h-3 w-3" />
          Le plus populaire
        </span>
      )}

      <h3 className="font-display text-2xl text-ink-900">{plan.name}</h3>
      <p className="mt-1 text-sm text-ink-500">{plan.tagline}</p>

      <div className="mt-6 flex items-baseline gap-1">
        <span className="font-display text-display-lg text-ink-900 tabular-nums">
          {display.amount}
        </span>
        <span className="text-sm text-ink-500">{display.currency}</span>
        <span className="text-sm text-ink-500">{display.period}</span>
      </div>
      {yearly && plan.interval === "monthly" && (
        <p className="mt-1 text-[10px] text-emerald-700">
          Économisez 15 % vs mensuel
        </p>
      )}

      <ul className="mt-7 flex-1 space-y-2.5 text-sm text-ink-700">
        <Limit
          label="Établissements"
          value={
            plan.max_establishments >= 50
              ? "Illimités"
              : `Jusqu'à ${plan.max_establishments}`
          }
        />
        <Limit
          label="Chambres / hôtel"
          value={
            plan.max_rooms_per_establishment >= 5000
              ? "Illimitées"
              : `Jusqu'à ${plan.max_rooms_per_establishment}`
          }
        />
        <Limit
          label="Utilisateurs inclus"
          value={plan.max_users >= 200 ? "200+" : `${plan.max_users}`}
        />
        <Limit label="Essai gratuit" value={`${plan.trial_days} jours`} />
        {plan.features.slice(0, 5).map((f) => (
          <li key={f} className="flex items-center gap-2">
            <Check className="h-3.5 w-3.5 shrink-0 text-gold-600" aria-hidden />
            <span className="truncate">{f}</span>
          </li>
        ))}
      </ul>

      <a
        href={`/signup?plan=${plan.code}`}
        className={cn(
          "mt-7 inline-flex h-11 items-center justify-center rounded-md px-4 text-sm font-medium transition-colors",
          highlighted
            ? "bg-gold-500 text-ink-950 hover:bg-gold-400"
            : "border border-ink-200 bg-canvas text-ink-900 hover:bg-canvas-subtle",
        )}
      >
        Démarrer avec {plan.name}
      </a>
    </article>
  );
}

function Limit({ label, value }: { label: string; value: string }) {
  return (
    <li className="flex items-center justify-between text-sm">
      <span className="text-ink-500">{label}</span>
      <span className="font-medium text-ink-900">{value}</span>
    </li>
  );
}

// ─── Comparison table ──────────────────────────────────────────────────────

const ROWS: { label: string; key: PlanLimitKey }[] = [
  { label: "Hôtels inclus", key: "max_establishments" },
  { label: "Chambres / hôtel", key: "max_rooms_per_establishment" },
  { label: "Utilisateurs inclus", key: "max_users" },
  { label: "Jours d'essai", key: "trial_days" },
];

type PlanLimitKey =
  | "max_establishments"
  | "max_rooms_per_establishment"
  | "max_users"
  | "trial_days";

function readPlanLimit(plan: PublicPlan, key: PlanLimitKey): number | null {
  switch (key) {
    case "max_establishments":
      return plan.max_establishments;
    case "max_rooms_per_establishment":
      return plan.max_rooms_per_establishment;
    case "max_users":
      return plan.max_users;
    case "trial_days":
      return plan.trial_days;
  }
}

function ComparisonTable({ plans }: { plans: PublicPlan[] }) {
  return (
    <div className="mt-16 overflow-x-auto rounded-2xl border border-ink-100 bg-canvas">
      <table className="w-full text-sm">
        <thead>
          <tr className="border-b border-ink-100 bg-canvas-subtle/40">
            <th className="px-5 py-3 text-left text-[10px] font-medium uppercase tracking-wider text-ink-500">
              Comparatif détaillé
            </th>
            {plans.map((p) => (
              <th
                key={p.id}
                className={cn(
                  "px-5 py-3 text-center text-[10px] font-medium uppercase tracking-wider",
                  p.isHighlighted
                    ? "bg-gold-50/50 text-gold-700"
                    : "text-ink-500",
                )}
              >
                {p.name}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-ink-100">
          {ROWS.map((row) => (
            <tr key={row.key}>
              <td className="px-5 py-3 text-ink-700">{row.label}</td>
              {plans.map((p) => {
                const raw = readPlanLimit(p, row.key);
                const display =
                  raw === null
                    ? "—"
                    : raw >= 9999
                      ? "∞"
                      : raw.toLocaleString("fr-FR");
                return (
                  <td
                    key={p.id}
                    className={cn(
                      "px-5 py-3 text-center font-mono tabular-nums",
                      p.isHighlighted ? "bg-gold-50/30 font-medium" : "text-ink-700",
                    )}
                  >
                    {display}
                  </td>
                );
              })}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
