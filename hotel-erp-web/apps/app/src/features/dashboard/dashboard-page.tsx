"use client";

import * as React from "react";
import { Euro, TrendingUp, Users, BedDouble, Building2, Sparkles } from "lucide-react";
import { PageSpinner, Card, CardContent, Badge } from "@/presentation/primitives";
import { StatCard } from "@/presentation/primitives";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentId } from "@hotel-erp/state";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";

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
    </div>
  );
}
