"use client";

import * as React from "react";
import { TrendingUp, Activity, Sparkles, Building2, Landmark, Gauge } from "lucide-react";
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
  Badge,
  PageError,
} from "@/presentation/primitives";
import { usePlatformKpis } from "../use-platform";
import { formatCurrency, formatPercent } from "@/presentation/formatters";
import type { PlatformAnalyticsPeriod, PlatformRevenueTrendPoint } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { SAAS_SUBSCRIPTION_STATUS_LABEL } from "@/presentation/status/status-registry";
import { statusLabel } from "@/presentation/status/status-labels";

const PERIOD_LABEL: Record<PlatformAnalyticsPeriod, string> = {
  "30d": "30 derniers jours",
  "90d": "90 derniers jours",
  ytd: "Depuis le 1er janvier",
  "1y": "12 derniers mois",
  all: "Historique complet",
};

const PERIODS: PlatformAnalyticsPeriod[] = ["30d", "90d", "ytd", "1y", "all"];

const USAGE_METRIC_LABEL: Record<string, string> = {
  notifications_email: "Notifications e-mail",
  notifications_sms: "Notifications SMS",
  storage_bytes: "Stockage",
};

const STATUS_BADGE: Record<string, "success" | "warning" | "danger" | "muted" | "info"> = {
  active: "success",
  trialing: "info",
  past_due: "warning",
  suspended: "muted",
  cancelled: "danger",
  pending_validation: "warning",
  rejected: "danger",
  archived: "muted",
};

/**
 * Vue d'ensemble plateforme — chantier 15 (lot 7).
 *
 * Analytique filtrable par période : le produit se vend-il (revenu,
 * conversions, churn), est-il utilisé (établissements actifs,
 * consommation de quota) ? Jamais de donnée d'exploitation
 * hôtelière — uniquement des agrégats commerciaux (règle du
 * périmètre plateforme).
 */
export default function PlatformDashboardPage() {
  const [period, setPeriod] = React.useState<PlatformAnalyticsPeriod>("ytd");
  const { data, isLoading, error } = usePlatformKpis(period);

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Console Plateforme"
        title="Vue d'ensemble"
        description="Pilotage SaaS — revenu, conversions, adoption. Jamais de donnée d'exploitation hôtelière."
        actions={
          data ? (
            <span className="font-mono text-[10px] text-ink-500">
              Au {new Date(data.as_of).toLocaleString("fr-FR")}
            </span>
          ) : undefined
        }
      />

      <div className="flex flex-wrap gap-2">
        {PERIODS.map((p) => (
          <button
            key={p}
            type="button"
            onClick={() => setPeriod(p)}
            className={`rounded-full border px-3 py-1 text-xs font-medium transition-colors ${
              period === p
                ? "border-gold-500 bg-gold-50 text-gold-700"
                : "border-ink-200 text-ink-500 hover:border-ink-300"
            }`}
          >
            {PERIOD_LABEL[p]}
          </button>
        ))}
      </div>

      {isLoading && <PageSpinner label="Chargement des indicateurs…" />}
      {error && <PageError kind="load" description={friendlyApiMessage(error)} />}

      {!isLoading && !error && data && (
        <>
          <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
              label="Groupes actifs"
              value={String(data.groups.active_count)}
              hint={`+${data.groups.new_in_period} sur la période`}
              icon={<Landmark className="h-4 w-4" />}
            />
            <StatCard
              label="Établissements actifs"
              value={String(data.establishments.active_count)}
              hint={`+${data.establishments.new_in_period} sur la période`}
              icon={<Building2 className="h-4 w-4" />}
            />
            <StatCard
              label="Conversions d'essai"
              value={String(data.subscriptions.trial_conversions_in_period)}
              hint="Essais devenus payants sur la période"
              icon={<Sparkles className="h-4 w-4" />}
            />
            <StatCard
              label="Résiliations"
              value={formatPercent(data.subscriptions.churn_rate_in_period * 100)}
              hint={`${data.subscriptions.cancelled_in_period} résiliation(s) sur la période`}
              icon={<Activity className="h-4 w-4" />}
            />
          </section>

          <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {Object.entries(data.revenue.by_currency).map(([currency, rev]) => (
              <Card key={currency}>
                <CardHeader>
                  <CardTitle className="flex items-center gap-2">
                    <TrendingUp className="h-4 w-4 text-gold-600" />
                    Revenu récurrent — {currency}
                  </CardTitle>
                  <CardDescription>{rev.active_subscriptions} abonnement(s) actif(s) dans cette devise</CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="flex items-baseline gap-2">
                    <span className="font-display text-display-md tabular-nums text-ink-900">
                      {formatCurrency(rev.mrr, currency)}
                    </span>
                    <span className="text-xs text-ink-500">MRR</span>
                  </div>
                  <p className="mt-1 text-sm text-ink-500">ARR : {formatCurrency(rev.arr, currency)}</p>
                  <p className="mt-1 text-xs text-ink-400">
                    Facturé sur la période : {formatCurrency(rev.invoiced_in_period, currency)}
                  </p>
                </CardContent>
              </Card>
            ))}
            {Object.keys(data.revenue.by_currency).length === 0 && (
              <Card>
                <CardContent>
                  <p className="py-4 text-sm italic text-ink-400">Aucun abonnement actif pour le moment.</p>
                </CardContent>
              </Card>
            )}
          </section>

          {data.revenue.trend.length > 0 && (
            <section className="grid grid-cols-1 gap-6">
              {Array.from(
                new Set(data.revenue.trend.flatMap((pt) => Object.keys(pt.by_currency))),
              ).map((currency) => (
                <RevenueTrendChart key={currency} currency={currency} trend={data.revenue.trend} />
              ))}
            </section>
          )}

          <section className="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <Card>
              <CardHeader>
                <CardTitle>Répartition par plan</CardTitle>
                <CardDescription>Abonnements actifs, tous statuts confondus.</CardDescription>
              </CardHeader>
              <CardContent>
                <ul className="space-y-3">
                  {data.subscriptions.by_plan.map((p) => (
                    <li key={p.plan_code} className="flex items-center justify-between">
                      <div>
                        <p className="text-sm font-medium text-ink-900">{p.plan_name}</p>
                        <p className="font-mono text-xs text-ink-500">{p.plan_code}</p>
                      </div>
                      <span className="font-mono text-sm tabular-nums text-ink-900">{p.count}</span>
                    </li>
                  ))}
                  {data.subscriptions.by_plan.length === 0 && (
                    <p className="text-sm italic text-ink-400">Aucun abonnement actif pour le moment.</p>
                  )}
                </ul>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Souscriptions par statut</CardTitle>
                <CardDescription>Toutes périodes confondues.</CardDescription>
              </CardHeader>
              <CardContent>
                <ul className="space-y-2">
                  {data.subscriptions.by_status.map((s) => (
                    <li key={s.status} className="flex items-center justify-between">
                      <Badge variant={STATUS_BADGE[s.status] ?? "muted"}>{statusLabel(SAAS_SUBSCRIPTION_STATUS_LABEL, s.status)}</Badge>
                      <span className="font-mono text-sm tabular-nums text-ink-900">{s.count}</span>
                    </li>
                  ))}
                </ul>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Établissements par statut</CardTitle>
                <CardDescription>Toute la plateforme.</CardDescription>
              </CardHeader>
              <CardContent>
                <ul className="space-y-2">
                  {data.establishments.by_status.map((s) => (
                    <li key={s.status} className="flex items-center justify-between">
                      <Badge variant={STATUS_BADGE[s.status] ?? "muted"}>{statusLabel(SAAS_SUBSCRIPTION_STATUS_LABEL, s.status)}</Badge>
                      <span className="font-mono text-sm tabular-nums text-ink-900">{s.count}</span>
                    </li>
                  ))}
                </ul>
              </CardContent>
            </Card>
          </section>

          <section className="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card>
              <CardHeader>
                <CardTitle>Groupes les plus facturés</CardTitle>
                <CardDescription>Classement sur la période — montant facturé, par devise.</CardDescription>
              </CardHeader>
              <CardContent>
                {data.groups.top_by_revenue.length === 0 ? (
                  <p className="py-2 text-sm italic text-ink-400">Aucune facture émise sur la période.</p>
                ) : (
                  <ul className="space-y-3">
                    {data.groups.top_by_revenue.map((g, i) => (
                      <li key={`${g.group_id}-${g.currency}`} className="flex items-center justify-between">
                        <div className="flex items-center gap-2">
                          <span className="font-mono text-xs text-ink-400">{i + 1}</span>
                          <span className="text-sm text-ink-900">{g.group_name}</span>
                        </div>
                        <span className="font-mono text-sm tabular-nums text-ink-900">
                          {formatCurrency(g.invoiced_in_period, g.currency)}
                        </span>
                      </li>
                    ))}
                  </ul>
                )}
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <Gauge className="h-4 w-4 text-gold-600" />
                  Adoption — consommation de quota
                </CardTitle>
                <CardDescription>Un signal d'usage réel, pas seulement commercial — période en cours.</CardDescription>
              </CardHeader>
              <CardContent>
                {data.usage.by_metric.length === 0 ? (
                  <p className="py-2 text-sm italic text-ink-400">Aucune consommation enregistrée.</p>
                ) : (
                  <ul className="space-y-4">
                    {data.usage.by_metric.map((m) => {
                      const pct = m.included > 0 ? Math.min(100, Math.round((m.used / m.included) * 100)) : 0;
                      return (
                        <li key={m.metric}>
                          <div className="mb-1 flex items-center justify-between text-sm">
                            <span className="text-ink-700">{USAGE_METRIC_LABEL[m.metric] ?? m.metric}</span>
                            <span className="font-mono text-xs tabular-nums text-ink-500">
                              {m.used.toLocaleString("fr-FR")} / {m.included.toLocaleString("fr-FR")}
                            </span>
                          </div>
                          <div className="h-1.5 w-full overflow-hidden rounded-full bg-ink-100">
                            <div
                              className="h-full rounded-full bg-gold-500"
                              style={{ width: `${pct}%` }}
                            />
                          </div>
                        </li>
                      );
                    })}
                  </ul>
                )}
              </CardContent>
            </Card>
          </section>
        </>
      )}
    </div>
  );
}

/**
 * Tendance mensuelle du revenu facturé, une devise à la fois — un
 * axe, une couleur unique (magnitude, pas identité), barres fines
 * arrondies, étiquette au survol via <title> natif.
 */
function RevenueTrendChart({
  currency,
  trend,
}: {
  currency: string;
  trend: PlatformRevenueTrendPoint[];
}) {
  const points = trend.map((pt) => ({ month: pt.month, value: pt.by_currency[currency] ?? 0 }));
  const max = Math.max(1, ...points.map((p) => p.value));
  const width = 720;
  const height = 160;
  const barGap = 6;
  const barWidth = points.length > 0 ? Math.max(4, width / points.length - barGap) : 0;

  return (
    <Card>
      <CardHeader>
        <CardTitle>Revenu facturé par mois — {currency}</CardTitle>
        <CardDescription>Montant réellement émis (factures SaaS), sur la période affichée.</CardDescription>
      </CardHeader>
      <CardContent>
        <svg
          viewBox={`0 0 ${width} ${height}`}
          className="w-full"
          role="img"
          aria-label={`Revenu mensuel facturé en ${currency}`}
        >
          <line x1={0} y1={height - 1} x2={width} y2={height - 1} stroke="var(--color-ink-100, #e5e7eb)" strokeWidth={1} />
          {points.map((p, i) => {
            const barHeight = max > 0 ? Math.max(2, (p.value / max) * (height - 24)) : 2;
            const x = i * (barWidth + barGap);
            const y = height - 1 - barHeight;
            return (
              <g key={p.month}>
                <rect x={x} y={y} width={barWidth} height={barHeight} rx={4} className="fill-gold-500">
                  <title>
                    {p.month} — {formatCurrency(p.value, currency)}
                  </title>
                </rect>
                <text
                  x={x + barWidth / 2}
                  y={height - 6}
                  textAnchor="middle"
                  className="fill-ink-400"
                  style={{ font: "9px monospace" }}
                >
                  {p.month.slice(5)}
                </text>
              </g>
            );
          })}
        </svg>
      </CardContent>
    </Card>
  );
}
