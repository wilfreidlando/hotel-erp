"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import {
  ArrowRight,
  Building2,
  BedDouble,
  TrendingUp,
  Users,
  LogIn,
  LogOut,
  Layers,
  Eye,
  Ban,
  Wrench,
  RefreshCw,
  ChevronRight,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  PageHeader,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
} from "@/presentation/primitives";
import { setActiveEstablishment, useEstablishmentId } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentList } from "@/features/establishments/hooks";
import { useGroupDashboard } from "@/features/dashboard/use-group-dashboard";
import type { GroupDashboardEstablishment, UUID } from "@hotel-erp/domain-types";

/**
 * /dashboard/chain — chain-level KPIs (Sprint "Chain Dashboard").
 *
 * The "Vue groupe" view for a multi-establishment owner. Shows
 * the aggregated KPIs across every hotel in the group, plus a
 * per-hotel comparison table that lets the owner drill into any
 * specific hotel by clicking the row.
 *
 * The "active establishment" context (the X-Establishment-Id
 * header) is set when the user clicks a hotel row — the row's
 * "Voir" button calls `setActiveEstablishment` then pushes the
 * regular `/dashboard` route. This way, the rest of the
 * application continues to operate on a single establishment.
 */
export default function ChainDashboardPage() {
  const router = useRouter();
  const { session, hydrated } = useSessionContext();
  const currentEstId = useEstablishmentId();
  const { data: establishmentsData } = useEstablishmentList();
  const establishments = establishmentsData?.data ?? [];
  // The first establishment's group_id is what we use — every
  // establishment of a single chain shares the same group_id.
  const groupId = establishments[0]?.group_id;
  const { data, isLoading, error, refetch, isFetching } = useGroupDashboard(
    groupId as UUID | undefined,
  );

  if (!hydrated) return <PageSpinner label="Chargement…" />;
  if (establishments.length === 0) {
    return (
      <EmptyState
        icon={<Wrench className="h-6 w-6" />}
        title="Aucun établissement"
        description="Vous devez d'abord créer un établissement pour accéder au tableau de bord."
        action={
          <Button asChild variant="gold" size="md">
            <Link href="/establishments">Configurer un établissement</Link>
          </Button>
        }
      />
    );
  }
  if (establishments.length === 1) {
    return (
      <EmptyState
        icon={<Building2 className="h-6 w-6" />}
        title="Un seul hôtel dans le groupe"
        description="La vue groupe est utile à partir de 2 hôtels. Pour l'instant, vous êtes sur la vue mono-hôtel."
        action={
          <Button asChild variant="gold" size="md">
            <Link href="/dashboard">Aller au tableau de bord</Link>
          </Button>
        }
      />
    );
  }

  if (isLoading || !data) {
    return <PageSpinner label="Chargement des KPIs du groupe…" />;
  }
  if (error) {
    return (
      <EmptyState
        icon={<Wrench className="h-6 w-6" />}
        title="Erreur"
        description={error.message}
      />
    );
  }

  const { totals, establishments: perHotel } = data;
  const isStale = isFetching;

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Vue groupe"
        title={data.group_name}
        description={`${perHotel.length} hôtels · Mise à jour ${
          isStale ? "en cours…" : `il y a quelques secondes`
        }`}
        actions={
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              leftIcon={<RefreshCw className={cn("h-3.5 w-3.5", isStale && "animate-spin")} />}
              onClick={() => void refetch()}
            >
              Rafraîchir
            </Button>
            <Button asChild variant="gold" size="sm">
              <Link href="/dashboard">
                Vue mono-hôtel
                <ArrowRight className="ml-1 h-3.5 w-3.5" />
              </Link>
            </Button>
          </div>
        }
      />

      {/* Aggregated KPIs */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <KpiCard
          label="Chambres (total)"
          value={String(totals.rooms_total)}
          hint={`${totals.rooms_vacant_clean} prêtes à la vente`}
          icon={<BedDouble className="h-4 w-4" />}
        />
        <KpiCard
          label="Taux d'occupation"
          value={`${totals.rooms_occupancy_pct} %`}
          hint={`${totals.rooms_occupied} / ${totals.rooms_total} chambres occupées`}
          icon={<TrendingUp className="h-4 w-4" />}
          tone="info"
        />
        <KpiCard
          label="Arrivées aujourd'hui"
          value={String(totals.arrivals_today)}
          hint={`${totals.departures_today} départs`}
          icon={<LogIn className="h-4 w-4" />}
          tone="success"
        />
        <KpiCard
          label="Bloquées / Hors service"
          value={String(totals.rooms_blocked + totals.rooms_out_of_service)}
          hint={`${totals.rooms_blocked} bloquées · ${totals.rooms_out_of_service} HS`}
          icon={<Ban className="h-4 w-4" />}
          tone="warning"
        />
      </div>

      {/* Per-hotel comparison */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2 text-base">
            <Layers className="h-4 w-4 text-gold-600" />
            Comparatif par hôtel
          </CardTitle>
          <CardDescription>
            Cliquez sur un hôtel pour basculer la console dessus.
          </CardDescription>
        </CardHeader>
        <CardContent className="p-0">
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-ink-100 bg-canvas-subtle/30 text-left">
                  <Th>Hôtel</Th>
                  <Th align="right">Chambres</Th>
                  <Th align="right">Occupation</Th>
                  <Th align="right">Arrivées / Départs</Th>
                  <Th align="right">{"\u00a0"}</Th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {perHotel.map((h) => (
                  <HotelRow
                    key={h.id}
                    hotel={h}
                    isCurrent={h.id === currentEstId}
                    onSwitch={() => {
                      setActiveEstablishment(h.id);
                      router.push("/dashboard");
                    }}
                  />
                ))}
              </tbody>
              <tfoot>
                <tr className="border-t-2 border-ink-200 bg-canvas-subtle/50 font-medium">
                  <Td className="text-sm font-display text-ink-900">
                    Total groupe
                  </Td>
                  <Td align="right" className="font-mono text-sm text-ink-900">
                    {totals.rooms_total}
                  </Td>
                  <Td align="right" className="font-mono text-sm text-ink-900">
                    {totals.rooms_occupancy_pct}%
                  </Td>
                  <Td align="right" className="font-mono text-sm text-ink-900">
                    {totals.arrivals_today} / {totals.departures_today}
                  </Td>
                  <Td>{""}</Td>
                </tr>
              </tfoot>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}

function KpiCard({
  label,
  value,
  hint,
  icon,
  tone = "default",
}: {
  label: string;
  value: string;
  hint?: string;
  icon?: React.ReactNode;
  tone?: "default" | "info" | "success" | "warning";
}) {
  return (
    <Card>
      <CardContent className="p-5">
        <div className="flex items-center justify-between">
          <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
            {label}
          </p>
          {icon && (
            <div
              className={cn(
                "flex h-7 w-7 items-center justify-center rounded-md",
                tone === "info" && "bg-ink-900 text-gold-500",
                tone === "success" && "bg-emerald-50 text-emerald-700",
                tone === "warning" && "bg-ruby-50 text-ruby-700",
                tone === "default" && "bg-canvas-subtle text-gold-700",
              )}
            >
              {icon}
            </div>
          )}
        </div>
        <p className="mt-3 font-display text-display-md tabular-nums text-ink-900">
          {value}
        </p>
        {hint && <p className="mt-1 text-xs text-ink-500">{hint}</p>}
      </CardContent>
    </Card>
  );
}

function Th({ children, align }: { children: React.ReactNode; align?: "left" | "right" }) {
  return (
    <th
      className={cn(
        "px-5 py-3 text-xs font-medium uppercase tracking-wider text-ink-500",
        align === "right" ? "text-right" : "text-left",
      )}
    >
      {children}
    </th>
  );
}

function Td({
  children,
  align,
  className,
}: {
  children: React.ReactNode;
  align?: "left" | "right";
  className?: string;
}) {
  return (
    <td
      className={cn(
        "px-5 py-3 text-sm text-ink-700",
        align === "right" && "text-right",
        className,
      )}
    >
      {children}
    </td>
  );
}

function HotelRow({
  hotel,
  isCurrent,
  onSwitch,
}: {
  hotel: GroupDashboardEstablishment;
  isCurrent: boolean;
  onSwitch: () => void;
}) {
  const tone =
    hotel.rooms.occupancy_pct >= 80
      ? "bg-ruby-500"
      : hotel.rooms.occupancy_pct >= 50
        ? "bg-gold-500"
        : "bg-emerald-500";
  return (
    <tr className="group hover:bg-canvas-subtle/40">
      <Td>
        <div className="flex items-center gap-2">
          <p className="font-medium text-ink-900">{hotel.name}</p>
          {isCurrent && <Badge variant="gold">Actuel</Badge>}
        </div>
        <p className="text-[10px] text-ink-500">
          {hotel.code} · {hotel.country_code} · {hotel.currency}
        </p>
      </Td>
      <Td align="right">
        <p className="font-mono text-sm tabular-nums text-ink-900">
          {hotel.rooms.total}
        </p>
        <p className="text-[10px] text-ink-500">
          {hotel.rooms.vacant_clean} propres · {hotel.rooms.vacant_dirty} sales
        </p>
      </Td>
      <Td align="right">
        <div className="flex items-center justify-end gap-2">
          <div className="h-1.5 w-16 overflow-hidden rounded-full bg-canvas-subtle">
            <div
              className={cn("h-full", tone)}
              style={{ width: `${Math.min(100, hotel.rooms.occupancy_pct)}%` }}
            />
          </div>
          <span className="font-mono text-sm tabular-nums text-ink-900">
            {hotel.rooms.occupancy_pct}%
          </span>
        </div>
      </Td>
      <Td align="right">
        <p className="font-mono text-sm tabular-nums text-ink-900">
          {hotel.arrivals_today} / {hotel.departures_today}
        </p>
        <p className="text-[10px] text-ink-500">arr. / dép.</p>
      </Td>
      <Td align="right">
        <Button
          variant="ghost"
          size="sm"
          leftIcon={<Eye className="h-3.5 w-3.5" />}
          onClick={onSwitch}
          disabled={isCurrent}
        >
          {isCurrent ? "Actif" : "Voir"}
          {!isCurrent && <ChevronRight className="ml-0.5 h-3.5 w-3.5" />}
          {!isCurrent && <ChevronRight className="ml-0.5 h-3.5 w-3.5" />}
        </Button>
      </Td>
    </tr>
  );
}
