"use client";

import * as React from "react";
import { Users, Receipt, TrendingUp, Activity, Sparkles, Building2 } from "lucide-react";
import {
  PageHeader,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  StatCard,
  EmptyState,
  PageSpinner,
} from "@/presentation/primitives";
import { usePlatformKpis } from "../use-platform";

/**
 * Platform Admin dashboard — SaaS business KPIs (Sprint 6 backend).
 *
 * Pulls live data from `GET /api/v1/platform/kpis` (admin-gated).
 * The previous placeholder numbers are gone; this is the source
 * of truth for the SaaS console's "Vue d'ensemble" page.
 */
export default function PlatformDashboardPage() {
  const { data, isLoading, error } = usePlatformKpis();

  if (isLoading) {
    return <PageSpinner label="Chargement des KPIs plateforme…" />;
  }
  if (error) {
    return (
      <EmptyState
        title="Erreur de chargement des KPIs"
        description={error.message}
      />
    );
  }

  // `data` is guaranteed defined here (TanStack-Query narrows after
  // the loading/error guards), but TypeScript still wants the guard.
  if (!data) return null;

  const churnPct = (data.churn_rate_30d * 100).toFixed(1);

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Console Plateforme"
        title="Vue d'ensemble"
        description="Pilotage SaaS — abonnements, MRR, conversions. Données calculées côté backend sur /platform/kpis (admin-gated)."
        actions={
          <span className="font-mono text-[10px] text-ink-500">
            Au{" "}
            {new Date(data.as_of).toLocaleString("fr-FR")}
          </span>
        }
      />

      <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Tenants actifs"
          value={String(data.active_tenants)}
          hint="Abonnements actifs, en essai ou en retard"
          icon={<Users className="h-4 w-4" />}
        />
        <StatCard
          label="MRR"
          value={`${data.mrr_eur} €`}
          hint={`ARR : ${data.arr_eur} €`}
          icon={<TrendingUp className="h-4 w-4" />}
        />
        <StatCard
          label="Conversions trial (30 j)"
          value={String(data.trial_conversions_30d)}
          hint="Trials devenus actifs sur 30 j"
          icon={<Sparkles className="h-4 w-4" />}
        />
        <StatCard
          label="Churn (30 j)"
          value={`${churnPct} %`}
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
              {data.subs_by_plan.map((p) => (
                <li
                  key={p.plan_code}
                  className="flex items-center justify-between"
                >
                  <div>
                    <p className="text-sm font-medium text-ink-900">
                      {p.plan_name}
                    </p>
                    <p className="font-mono text-xs text-ink-500">
                      {p.plan_code}
                    </p>
                  </div>
                  <span className="font-mono text-sm tabular-nums text-ink-900">
                    {p.count}
                  </span>
                </li>
              ))}
              {data.subs_by_plan.length === 0 && (
                <p className="text-sm italic text-ink-400">
                  Aucun abonnement actif pour le moment.
                </p>
              )}
            </ul>
          </CardContent>
        </Card>

        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle>Établissements sur la plateforme</CardTitle>
            <CardDescription>
              Total agrégé sur tous les tenants — utilisé pour facturer
              les overages.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="flex items-baseline gap-3">
              <span className="font-display text-display-md tabular-nums text-ink-900">
                {data.establishments_count}
              </span>
              <span className="flex items-center gap-1 text-sm text-ink-500">
                <Building2 className="h-3.5 w-3.5" />
                établissements
              </span>
            </div>
            <p className="mt-3 text-sm text-ink-500">
              Calcul du MRR : somme des prix des abonnements actifs
              (annualisés divisés par 12 pour les plans yearly).
            </p>
            <p className="mt-1 font-mono text-xs text-ink-400">
              <Receipt className="mr-1 inline h-3.5 w-3.5" />
              Mesure prise à {new Date(data.as_of).toLocaleTimeString("fr-FR")}.
            </p>
          </CardContent>
        </Card>
      </section>
    </div>
  );
}
