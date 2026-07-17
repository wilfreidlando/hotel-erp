"use client";

import * as React from "react";
import { Users, Receipt, TrendingUp, Activity, Sparkles } from "lucide-react";
import { PageHeader, Card, CardContent, CardHeader, CardTitle, CardDescription, StatCard, EmptyState, PageSpinner } from "@/presentation/primitives";

/**
 * Platform Admin dashboard — SaaS business KPIs.
 *
 * For V1, KPIs are placeholders (backend doesn't expose a `/platform/kpis`
 * endpoint yet). Once it does, replace the const block with a
 * `usePlatformKpis()` hook.
 */
export default function PlatformDashboardPage() {
  // Placeholder KPIs — replaced with live data once /platform/kpis exists.
  const kpis = {
    active_tenants: 47,
    mrr_eur: "18 420,00",
    arr_eur: "221 040,00",
    trial_conversions_30d: 6,
    establishments_count: 84,
    churn_rate_30d: 0.018,
    subs_by_plan: [
      { plan_code: "starter", plan_name: "Starter", count: 22 },
      { plan_code: "pro", plan_name: "Professional", count: 18 },
      { plan_code: "enterprise", plan_name: "Enterprise", count: 7 },
    ],
  };

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Console Plateforme"
        title="Vue d'ensemble"
        description="Pilotage SaaS — abonnements, MRR, conversions. Sans métier hôtelier."
      />

      <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Tenants actifs"
          value={String(kpis.active_tenants)}
          hint="Abonnements actifs ou en essai"
          icon={<Users className="h-4 w-4" />}
        />
        <StatCard
          label="MRR"
          value={`${kpis.mrr_eur} €`}
          delta="+8,2 %"
          trend="up"
          hint={`ARR : ${kpis.arr_eur} €`}
          icon={<TrendingUp className="h-4 w-4" />}
        />
        <StatCard
          label="Conversions trial (30 j)"
          value={String(kpis.trial_conversions_30d)}
          hint="Trials → actifs"
          icon={<Sparkles className="h-4 w-4" />}
        />
        <StatCard
          label="Churn (30 j)"
          value={`${(kpis.churn_rate_30d * 100).toFixed(1)} %`}
          hint="Annulations / base active"
          icon={<Activity className="h-4 w-4" />}
        />
      </section>

      <section className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card>
          <CardHeader>
            <CardTitle>Répartition par plan</CardTitle>
            <CardDescription>Distribution des abonnements actifs par plan.</CardDescription>
          </CardHeader>
          <CardContent>
            <ul className="space-y-3">
              {kpis.subs_by_plan.map((p) => (
                <li key={p.plan_code} className="flex items-center justify-between">
                  <div>
                    <p className="text-sm font-medium text-ink-900">{p.plan_name}</p>
                    <p className="text-xs text-ink-500 font-mono">{p.plan_code}</p>
                  </div>
                  <span className="font-mono text-sm tabular-nums text-ink-900">{p.count}</span>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>

        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle>Établissements sur la plateforme</CardTitle>
            <CardDescription>
              Total agrégé sur tous les tenants — utilisé pour facturer les overages.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="flex items-baseline gap-3">
              <span className="font-display text-display-md tabular-nums text-ink-900">
                {kpis.establishments_count}
              </span>
              <span className="text-sm text-ink-500">établissements</span>
            </div>
            <p className="mt-3 text-sm text-ink-500">
              Calcul du MRR : somme des prix des abonnements actifs (annualisés
              divisés par 12 pour les plans yearly).
            </p>
          </CardContent>
        </Card>
      </section>
    </div>
  );
}
