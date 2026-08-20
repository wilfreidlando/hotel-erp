"use client";

import * as React from "react";
import Link from "next/link";
import { Euro, TrendingUp, Users, BedDouble, Building2, Sparkles, Package, Truck, AlertCircle, Clock } from "lucide-react";
import { PageSpinner, Card, CardContent, CardHeader, CardTitle, CardDescription, Badge } from "@/presentation/primitives";
import { StatCard } from "@/presentation/primitives";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentId } from "@hotel-erp/state";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";
import { useInventoryDashboard, useItemsNeedingReorder } from "@/features/inventory/hooks";
import { usePurchasingDashboard } from "@/features/purchasing/hooks";
import { formatCurrency, formatRelative } from "@/presentation/formatters";

/**
 * Live KPIs derived from the rooms and reservations endpoints.
 *
 * Backend doesn't ship a /dashboard/stats endpoint yet (see ADR-0014
 * §"Report an endpoint that doesn't exist"). So we compute the
 * KPIs from the rooms list (occupancy, availability) and a paginated
 * reservations query (today's arrivals/departures). When /dashboard/stats
 * lands, this composable can swap to it.
 */

interface DashboardStats {
  total: number;
  vacant_clean: number;
  vacant_dirty: number;
  // Chantier 16 — Vague 1 (M2-17) : compte les chambres en
  // transition ménage. Sans cette clé, les chambres en
  // `cleaning_in_progress` sont silencieusement écartées du calcul
  // — le dashboard sous-estime l'occupation réelle, et l'opérateur
  // ne sait pas qu'une chambre sera bientôt vendable.
  cleaning_in_progress: number;
  occupied_clean: number;
  occupied_dirty: number;
  inspected: number;
  blocked: number;
  out_of_service: number;
  out_of_order: number;
}

function computeStats(rooms: { status: string }[]): DashboardStats {
  const counts: DashboardStats = {
    total: rooms.length,
    vacant_clean: 0,
    vacant_dirty: 0,
    cleaning_in_progress: 0,
    occupied_clean: 0,
    occupied_dirty: 0,
    inspected: 0,
    blocked: 0,
    out_of_service: 0,
    out_of_order: 0,
  };
  for (const r of rooms) {
    if (r.status in counts) {
      counts[r.status as keyof DashboardStats]++;
    }
  }
  return counts;
}

export default function DashboardPage() {
  const { session } = useSessionContext();
  const establishmentId = useEstablishmentId();
  const userName = session?.user.name ?? "";
  const firstName = userName.split(/\s+/)[0] ?? userName;
  const greeting = React.useMemo(() => {
    const h = new Date().getHours();
    if (h < 5) return "Bonne nuit";
    if (h < 12) return "Bonjour";
    if (h < 18) return "Bon après-midi";
    return "Bonsoir";
  }, []);

  // Establishments bound to the user, plus the active one.
  const establishments = session?.user.establishments ?? [];
  const activeEstablishment = React.useMemo(
    () => establishments.find((e) => e.id === establishmentId) ?? null,
    [establishments, establishmentId],
  );

  // Pull a big enough slice of rooms to compute occupancy stats.
  // (Backend caps per_page; we cap at 200 — fine for a dashboard view.)
  const { data: roomsPage, isLoading: roomsLoading } = useRoomList({ per_page: 200 });
  const rooms = roomsPage?.data ?? [];

  const stats = React.useMemo(() => computeStats(rooms), [rooms]);
  const occupancyPct = stats.total
    ? Math.round(
        ((stats.occupied_clean + stats.occupied_dirty) / stats.total) * 100,
      )
    : 0;
  const cleanPct = stats.total
    ? Math.round(
        ((stats.vacant_clean + stats.inspected) / stats.total) * 100,
      )
    : 0;

  // Today's check-ins: pull a small reservations slice and filter client-side.
  const today = new Date().toISOString().slice(0, 10);
  const reservationsQuery = useQuery({
    queryKey: ["dashboard", "today-reservations", today, establishmentId],
    queryFn: async () => {
      if (!session) return null;
      const client = createApiClient({ session });
      return client.reservations.list({ check_in_from: today, check_in_to: today, per_page: 50 });
    },
    enabled: !!session && !!establishmentId,
  });
  const todayArrivals = reservationsQuery.data?.data?.length ?? 0;

  // Operational queries (inventory + purchasing) for the alerts section.
  const inventoryDashboard = useInventoryDashboard(establishmentId ?? "");
  const purchasingDashboard = usePurchasingDashboard(establishmentId ?? "");

  if (roomsLoading) return <PageSpinner label="Chargement des indicateurs…" />;

  return (
    <div className="space-y-6">
      {/* Greeting + active establishment */}
      <Card>
        <CardContent className="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
              {greeting}
            </p>
            <h1 className="mt-1 font-display text-display-sm text-ink-900">
              {firstName ? `${firstName},` : "Bienvenue."}
            </h1>
            {activeEstablishment ? (
              <p className="mt-1 flex items-center gap-1.5 text-sm text-ink-500">
                <Building2 className="h-3.5 w-3.5 text-gold-600" aria-hidden />
                <span>
                  {activeEstablishment.name}
                  {activeEstablishment.role && (
                    <Badge variant="muted" className="ml-2 align-middle">
                      {activeEstablishment.role}
                    </Badge>
                  )}
                </span>
              </p>
            ) : (
              <p className="mt-1 flex items-center gap-1.5 text-sm text-ink-500">
                <Sparkles className="h-3.5 w-3.5 text-gold-600" aria-hidden />
                Sélectionnez un établissement dans le sélecteur en haut pour commencer.
              </p>
            )}
          </div>
        </CardContent>
      </Card>

      {/* KPIs */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Chambres"
          value={String(stats.total)}
          hint={`${stats.vacant_clean + stats.inspected} prêtes à la vente`}
          icon={<BedDouble className="h-4 w-4" />}
        />
        <StatCard
          label="Taux d'occupation"
          value={`${occupancyPct} %`}
          delta={occupancyPct > 0 ? `${occupancyPct}%` : undefined}
          trend={occupancyPct >= 50 ? "up" : "down"}
          icon={<TrendingUp className="h-4 w-4" />}
        />
        <StatCard
          label="Chambres propres"
          value={`${cleanPct} %`}
          hint={`${stats.vacant_clean + stats.inspected} / ${stats.total}`}
          icon={<Euro className="h-4 w-4" />}
        />
        <StatCard
          label="Arrivées aujourd'hui"
          value={String(todayArrivals)}
          hint={`au ${new Intl.DateTimeFormat("fr-FR", { day: "2-digit", month: "long" }).format(new Date())}`}
          icon={<Users className="h-4 w-4" />}
        />
      </div>

      {/* Operational alerts — quick overview */}
      <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <OperationalCard
          title="Stocks"
          icon={<Package className="h-5 w-5" />}
          href="/inventory"
          alerts={[
            {
              label: "Articles sous le seuil",
              value: inventoryDashboard.data?.low_stock_count ?? 0,
              variant: (inventoryDashboard.data?.low_stock_count ?? 0) > 0 ? "warning" : "neutral",
            },
            {
              label: "Ruptures",
              value: inventoryDashboard.data?.out_of_stock_count ?? 0,
              variant: (inventoryDashboard.data?.out_of_stock_count ?? 0) > 0 ? "danger" : "neutral",
            },
          ]}
        />
        <OperationalCard
          title="Approvisionnements"
          icon={<Truck className="h-5 w-5" />}
          href="/purchasing"
          alerts={[
            {
              label: "Demandes à valider",
              value: purchasingDashboard.data?.pending_purchase_requests ?? 0,
              variant: (purchasingDashboard.data?.pending_purchase_requests ?? 0) > 0 ? "warning" : "neutral",
            },
            {
              label: "À rapprocher",
              value: purchasingDashboard.data?.pending_invoices ?? 0,
              variant: (purchasingDashboard.data?.pending_invoices ?? 0) > 0 ? "warning" : "neutral",
            },
          ]}
        />
        <OperationalCard
          title="Trésorerie fournisseurs"
          icon={<Euro className="h-5 w-5" />}
          href="/purchasing/invoices"
          alerts={[
            {
              label: "À payer",
              value: formatCurrency(purchasingDashboard.data?.total_to_pay_amount ?? 0),
              variant: "neutral",
            },
            {
              label: "BC ouverts",
              value: purchasingDashboard.data?.open_purchase_orders ?? 0,
              variant: "neutral",
            },
          ]}
        />
      </div>
    </div>
  );
}

function OperationalCard({
  title,
  icon,
  href,
  alerts,
}: {
  title: string;
  icon: React.ReactNode;
  href: string;
  alerts: Array<{ label: string; value: string | number; variant: "warning" | "danger" | "neutral" }>;
}) {
  const hasAlert = alerts.some((a) => a.variant !== "neutral" && (typeof a.value === "number" ? a.value > 0 : true));
  return (
    <Link href={href}>
      <Card className="transition-all hover:shadow-elevated">
        <CardHeader className="flex flex-row items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="rounded-md bg-canvas-subtle p-2 text-ink-700">{icon}</div>
            <CardTitle>{title}</CardTitle>
          </div>
          {hasAlert && (
            <Badge variant="warning" dot>
              Action
            </Badge>
          )}
        </CardHeader>
        <CardContent>
          <ul className="space-y-2">
            {alerts.map((a, i) => (
              <li key={i} className="flex items-center justify-between text-sm">
                <span className="text-ink-500">{a.label}</span>
                <span
                  className={
                    a.variant === "danger"
                      ? "font-medium text-ruby-700"
                      : a.variant === "warning"
                      ? "font-medium text-amber-700"
                      : "font-medium text-ink-900"
                  }
                >
                  {a.value}
                </span>
              </li>
            ))}
          </ul>
        </CardContent>
      </Card>
    </Link>
  );
}
