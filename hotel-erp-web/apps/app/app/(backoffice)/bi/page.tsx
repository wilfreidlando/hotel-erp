"use client";

/**
 * M40 — BI Dashboard (back-office).
 *
 * Sprint C6 — historical KPI trends. The live operational numbers come
 * from the rooms/reservations endpoints; this page shows the daily
 * snapshot history + revenue breakdown by source.
 */
import * as React from "react";
import { useQuery, useMutation } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Button, Badge, PageSpinner, EmptyState, useToast,
  Breadcrumbs,
} from "@/presentation/primitives";
import {
  TrendingUp, BarChart3, RefreshCw, BedDouble, Banknote,
  Users, PercentCircle,
} from "lucide-react";
import type {
  KpiSnapshotDTO,
} from "@hotel-erp/api-client/modules/reputation-complaint-bi";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";

export default function BiDashboardPage() {
  const { session } = useSessionContext();
  const toast = useToast();
  const fx = useCurrencyConversion();
  const [days, setDays] = React.useState<number>(30);

  const kpis = useQuery({
    queryKey: ["bi", "kpis", days],
    enabled: !!session,
    queryFn: async (): Promise<KpiSnapshotDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const to = new Date().toISOString().slice(0, 10);
      const fromDate = new Date();
      fromDate.setDate(fromDate.getDate() - days);
      const from = fromDate.toISOString().slice(0, 10);
      const res = await client.reputationComplaintBi.kpis({ from, to });
      return res.data ?? [];
    },
  });

  const breakdown = useQuery({
    queryKey: ["bi", "revenue-breakdown", days],
    enabled: !!session,
    queryFn: async () => {
      if (!session) return null;
      const client = createApiClient({ session });
      const to = new Date().toISOString().slice(0, 10);
      const fromDate = new Date();
      fromDate.setDate(fromDate.getDate() - days);
      const from = fromDate.toISOString().slice(0, 10);
      const res = await client.reputationComplaintBi.revenueBreakdown({ from, to });
      return res.data;
    },
  });

  const runSnapshot = useMutation({
    mutationFn: async () => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.reputationComplaintBi.runKpiSnapshot();
    },
    onSuccess: () => {
      toast.success("Snapshot généré.");
    },
  });

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Module 40"
        title="BI — Indicateurs"
        description="Taux d'occupation, ADR, RevPAR. Snapshot quotidien pour tendances long-terme."
        actions={
          <div className="flex items-center gap-2">
            <select
              value={days}
              onChange={(e) => setDays(Number(e.target.value))}
              className="h-9 rounded-md border border-ink-200 bg-canvas px-2 text-sm"
            >
              <option value={7}>7j</option>
              <option value={30}>30j</option>
              <option value={90}>90j</option>
              <option value={365}>1an</option>
            </select>
            <Button
              variant="outline"
              size="sm"
              onClick={() => runSnapshot.mutate()}
              isLoading={runSnapshot.isPending}
            >
              <RefreshCw className="mr-2 h-3.5 w-3.5" />
              Snapshot aujourd&apos;hui
            </Button>
          </div>
        }
      />

      {breakdown.data && (
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-4">
          <KpiCard
            icon={<PercentCircle className="h-4 w-4" />}
            label="Occupation moy."
            value={
              breakdown.data.averages?.occupancy_pct !== undefined
                ? `${breakdown.data.averages.occupancy_pct.toFixed(1)} %`
                : "—"
            }
          />
          <KpiCard
            icon={<BedDouble className="h-4 w-4" />}
            label="Chambres vendues"
            value={String(breakdown.data.totals?.rooms_sold ?? 0)}
            sub={`${breakdown.data.period?.days ?? 0} jours`}
          />
          <KpiCard
            icon={<Banknote className="h-4 w-4" />}
            label="ADR (Avg Daily Rate)"
            value={
              breakdown.data.averages?.adr_cents !== undefined
                ? fx.formatBase(Number(breakdown.data.averages.adr_cents))
                : "—"
            }
          />
          <KpiCard
            icon={<Users className="h-4 w-4" />}
            label="Check-ins / Check-outs"
            value={`${breakdown.data.totals?.check_ins ?? 0} / ${breakdown.data.totals?.check_outs ?? 0}`}
            sub={`Annulations : ${breakdown.data.totals?.cancellations ?? 0}`}
          />
        </div>
      )}

      {kpis.isLoading && <PageSpinner label="Chargement des KPI…" />}
      {kpis.data && kpis.data.length === 0 && (
        <EmptyState
          icon={<BarChart3 className="h-6 w-6" />}
          title="Aucun snapshot"
          description="Cliquez sur « Snapshot aujourd'hui » pour amorcer la série."
        />
      )}
      {kpis.data && kpis.data.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <TrendingUp className="h-4 w-4 text-gold-600" />
              Tendance sur {days}j
            </CardTitle>
            <CardDescription>
              {kpis.data.length} snapshots — du plus ancien au plus récent.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-ink-100 text-xs uppercase tracking-wider text-ink-500">
                  <th className="px-3 py-2 text-left">Date</th>
                  <th className="px-3 py-2 text-right">Occupation</th>
                  <th className="px-3 py-2 text-right">Chambres</th>
                  <th className="px-3 py-2 text-right">RevPAR</th>
                </tr>
              </thead>
              <tbody>
                {kpis.data.slice(-14).map((k) => (
                  <tr key={k.id} className="border-b border-ink-100/50">
                    <td className="px-3 py-2 font-mono text-xs text-ink-500">
                      {k.snapshot_date}
                    </td>
                    <td className="px-3 py-2 text-right font-mono text-xs">
                      {Number(k.occupancy_pct).toFixed(1)} %
                    </td>
                    <td className="px-3 py-2 text-right font-mono text-xs">
                      {k.rooms_sold} / {k.rooms_available}
                    </td>
                    <td className="px-3 py-2 text-right font-mono text-xs">
                      {fx.formatBase(Number(k.revpar_cents))}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </CardContent>
        </Card>
      )}
    </div>
  );
}

function KpiCard({
  icon,
  label,
  value,
  sub,
}: {
  icon: React.ReactNode;
  label: string;
  value: string;
  sub?: string;
}) {
  return (
    <Card>
      <CardContent className="flex flex-col gap-2 p-5">
        <div className="flex items-center gap-2 text-xs font-medium uppercase tracking-wider text-ink-500">
          {icon}
          {label}
        </div>
        <p className="font-display text-display-md tabular-nums text-ink-900">
          {value}
        </p>
        {sub && <p className="text-[10px] text-ink-400">{sub}</p>}
      </CardContent>
    </Card>
  );
}