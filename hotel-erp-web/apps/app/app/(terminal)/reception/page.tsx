"use client";

/**
 * Reception page (terminal / kiosk).
 *
 * Sprint B4 — wired to real backend data. The terminal polls the
 * `GET /terminals/{id}/state` endpoint every 5 s and renders:
 *  - live occupancy (room status counts)
 *  - today's expected check-ins
 *  - currently in-house reservations
 *  - quick actions (check-in / check-out / housekeeping / maintenance)
 *
 * Offline behaviour: when the API is unreachable, the TanStack
 * Query retry / error state surfaces a "Mode dégradé" banner. The
 * cached state continues to render so the operator can still
 * navigate offline.
 */
import * as React from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
  useToast,
} from "@/presentation/primitives";
import {
  Wifi,
  WifiOff,
  LogIn,
  LogOut,
  Sparkles,
  BedDouble,
  Wrench,
  CheckCircle2,
} from "lucide-react";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentId } from "@hotel-erp/state";
import { queryKeys } from "@hotel-erp/query";
import { useReverbChannel } from "@/application/realtime/reverb-provider";
import { useReservationsRepository } from "@/application/providers/repository-provider";
import type { Room, Reservation } from "@hotel-erp/domain-types";

interface ArrivalDTO {
  id: string;
  reference: string;
  guest_name: string;
  check_in_date: string;
  status: string;
  nights: number;
  vip: boolean;
}

interface TerminalStateDTO {
  data: {
    terminal: {
      id: string;
      name: string;
      type: string;
      is_online: boolean;
      last_seen_at: string | null;
    };
    establishment: {
      id: string;
      room_count: number;
      rooms_by_status: Record<string, number>;
    };
    today: {
      date: string;
      arrivals: ArrivalDTO[];
      departures: ArrivalDTO[];
      arrivals_count: number;
      departures_count: number;
    };
    in_house: number;
  };
}

export default function ReceptionPage() {
  const { session } = useSessionContext();
  const activeEstablishmentId = useEstablishmentId();
  const toast = useToast();

  // In a real deployment, the terminal id is read from the device's
  // configuration (X-Terminal-Id header). For the dev sandbox, we
  // pick the first terminal of the active establishment.
  const [terminalId, setTerminalId] = React.useState<string | null>(null);

  React.useEffect(() => {
    if (!session || !activeEstablishmentId) return;
    let cancelled = false;
    (async () => {
      try {
        const client = createApiClient({ session });
        const result = await fetch(
          `${process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000/api/v1"}/terminals?establishment_id=${activeEstablishmentId}&status=active&per_page=1`,
          { headers: { Authorization: `Bearer ${session.token}` } },
        );
        if (!result.ok) throw new Error("Failed to load terminal list");
        const body = await result.json();
        const first = (body?.data ?? [])[0];
        if (!cancelled) setTerminalId(first?.id ?? null);
      } catch (err) {
        toast.error("Aucun terminal actif — vérifiez l'enrollment.");
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [session, activeEstablishmentId, toast]);

  // F4-T3 — Reverb real-time: room.status.changed and reservation.created
  // invalidate the relevant queries so the dashboard updates without
  // polling. Reverb is event-driven; we keep the 30s refetchInterval
  // as a fallback for missed events.
  const qc = useQueryClient();
  useReverbChannel(
    activeEstablishmentId ? `private-establishment.${activeEstablishmentId}` : null,
    {
      "room.status.changed": () => {
        qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
        qc.invalidateQueries({ queryKey: queryKeys.terminals.all });
      },
      "reservation.created": () => {
        qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      },
      "check.in.completed": () => {
        qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      },
    },
  );

  const reservationsRepo = useReservationsRepository();

  const stateQuery = useQuery({
    queryKey: terminalId
      ? (queryKeys.terminals.detail(terminalId) ?? ["terminals", "state", terminalId])
      : ["terminals", "state", "pending"],
    enabled: !!terminalId && !!session,
    refetchInterval: 30_000, // F4-T5 — fallback only; primary updates via Reverb
    queryFn: async (): Promise<TerminalStateDTO | null> => {
      if (!terminalId || !session) return null;
      // Use fetch directly because the api-client doesn't yet expose
      // `state()`. We round-trip through the established http client
      // to reuse the auth header + base URL.
      const res = await fetch(
        `${process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000/api/v1"}/terminals/${terminalId}/state`,
        { headers: { Authorization: `Bearer ${session.token}` } },
      );
      if (!res.ok) {
        throw new Error(`Terminal state ${res.status}: ${await res.text()}`);
      }
      return res.json();
    },
  });

  // F1-T3 — fetch today's arrivals + departures through the
  // repository (PowerSync when offline, HTTP otherwise). This is the
  // primary data source for the lists below; the terminal-state endpoint
  // is only used for counts.
  const todayIso = new Date().toISOString().slice(0, 10);
  const arrivalsQuery = useQuery({
    queryKey: [...queryKeys.reservations.list({ establishment_id: activeEstablishmentId ?? undefined, status: "CONFIRMED" })],
    enabled: !!activeEstablishmentId,
    queryFn: async () => {
      if (!activeEstablishmentId) return { items: [], nextCursor: null };
      return reservationsRepo.list({
        filter: { establishment_id: activeEstablishmentId, status: "CONFIRMED" },
        limit: 50,
      });
    },
  });
  const departuresQuery = useQuery({
    queryKey: [...queryKeys.reservations.list({ establishment_id: activeEstablishmentId ?? undefined, status: "CHECKED_IN" })],
    enabled: !!activeEstablishmentId,
    queryFn: async () => {
      if (!activeEstablishmentId) return { items: [], nextCursor: null };
      return reservationsRepo.list({
        filter: { establishment_id: activeEstablishmentId, status: "CHECKED_IN" },
        limit: 50,
      });
    },
  });

  const data = stateQuery.data?.data;
  const roomsByStatus = data?.establishment.rooms_by_status ?? {};
  const totalRooms = data?.establishment.room_count ?? 0;
  const occupied =
    (roomsByStatus["occupied_clean"] ?? 0) + (roomsByStatus["occupied_dirty"] ?? 0);
  const vacant =
    (roomsByStatus["vacant_clean"] ?? 0) +
    (roomsByStatus["vacant_dirty"] ?? 0) +
    (roomsByStatus["vacant_inspected"] ?? 0);

  // Use repository data when available (offline-friendly), fall back to
  // terminal-state endpoint.
  const arrivals = arrivalsQuery.data?.items ?? data?.today.arrivals ?? [];
  const departures = departuresQuery.data?.items ?? data?.today.departures ?? [];

  if (stateQuery.isLoading || arrivalsQuery.isLoading || departuresQuery.isLoading) {
    return <PageSpinner label="Connexion au serveur…" />;
  }

  return (
    <div className="space-y-6">
      <Card variant="gold">
        <CardHeader className="pb-4">
          <div className="flex items-start justify-between">
            <div>
              <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
                En direct
              </p>
              <CardTitle className="mt-2 text-display-md">
                {data?.terminal.name ?? "Réception"}
              </CardTitle>
              <CardDescription className="mt-2">
                {data
                  ? `${data.establishment.id.slice(0, 8)} · ${totalRooms} chambres · ${data.today.arrivals_count} arrivées`
                  : "Terminal non configuré"}
              </CardDescription>
            </div>
            <div
              className={`rounded-full p-2 ${
                data?.terminal.is_online
                  ? "bg-emerald-100 text-emerald-700"
                  : "bg-ruby-100 text-ruby-700"
              }`}
              title={data?.terminal.is_online ? "En ligne" : "Hors ligne"}
            >
              {data?.terminal.is_online ? (
                <Wifi className="h-5 w-5" />
              ) : (
                <WifiOff className="h-5 w-5" />
              )}
            </div>
          </div>
        </CardHeader>
        <CardContent className="grid grid-cols-3 gap-4">
          <Stat
            icon={<BedDouble className="h-4 w-4" />}
            label="Disponibles"
            value={vacant}
            sub={`${totalRooms} au total`}
          />
          <Stat
            icon={<Sparkles className="h-4 w-4" />}
            label="Occupées"
            value={occupied}
            sub={`${Math.round((occupied / Math.max(totalRooms, 1)) * 100)}% occupation`}
          />
          <Stat
            icon={<LogIn className="h-4 w-4" />}
            label="Arrivées"
            value={data?.today.arrivals_count ?? 0}
            sub={`${data?.today.departures_count ?? 0} départs`}
          />
        </CardContent>
      </Card>

      <section>
        <h2 className="mb-3 font-display text-2xl text-ink-900">Actions rapides</h2>
        <div className="grid grid-cols-2 gap-3">
          <ActionTile
            href="/reservations"
            label="Check-in"
            hint="Arrivée client"
            tone="primary"
            icon={<LogIn className="h-5 w-5" />}
          />
          <ActionTile
            href="/reservations"
            label="Check-out"
            hint="Départ client"
            tone="primary"
            icon={<LogOut className="h-5 w-5" />}
          />
          <ActionTile
            href="/housekeeping"
            label="Marquer propre"
            hint="Étage terminé"
            tone="secondary"
            icon={<CheckCircle2 className="h-5 w-5" />}
          />
          <ActionTile
            href="/maintenance"
            label="Maintenance"
            hint="Ouvrir ticket"
            tone="secondary"
            icon={<Wrench className="h-5 w-5" />}
          />
        </div>
      </section>

      <section>
        <div className="mb-3 flex items-baseline justify-between">
          <h2 className="font-display text-2xl text-ink-900">Aujourd&apos;hui</h2>
          <Badge variant="info">
            {data?.today.arrivals_count ?? 0} réservations
          </Badge>
        </div>
        <Card>
          {arrivals.length === 0 ? (
            <EmptyState
              title="Aucune arrivée prévue"
              description="Aucune réservation confirmée n'attend un check-in aujourd'hui."
            />
          ) : (
            <CardContent className="divide-y divide-ink-100 p-0">
              {arrivals.map((a) => (
                <Arrival
                  key={a.id}
                  name={"guest_name" in a ? a.guest_name : `${a.guest?.first_name ?? ""} ${a.guest?.last_name ?? ""}`.trim()}
                  reference={a.reference}
                  nights={a.nights}
                  vip={"vip" in a ? a.vip : a.guest?.vip ?? false}
                />
              ))}
            </CardContent>
          )}
        </Card>
      </section>

      {stateQuery.error && (
        <p className="text-sm text-ruby-700 bg-ruby-50 border border-ruby-200 rounded-md px-3 py-2">
          Mode dégradé — l&apos;API n&apos;a pas répondu. Affichage des
          dernières données connues.
        </p>
      )}
    </div>
  );
}

function Stat({
  icon,
  label,
  value,
  sub,
}: {
  icon: React.ReactNode;
  label: string;
  value: number;
  sub?: string;
}) {
  return (
    <div className="text-center">
      <div className="mb-1 flex items-center justify-center gap-1 text-ink-500">
        {icon}
        <span className="text-[10px] uppercase tracking-wider">{label}</span>
      </div>
      <p className="font-display text-display-sm tabular-nums text-ink-900">
        {value}
      </p>
      {sub && <p className="mt-1 text-[10px] text-ink-400">{sub}</p>}
    </div>
  );
}

function ActionTile({
  href,
  label,
  hint,
  tone,
  icon,
}: {
  href: string;
  label: string;
  hint: string;
  tone: "primary" | "secondary";
  icon: React.ReactNode;
}) {
  return (
    <a
      href={href}
      className="group flex flex-col items-start gap-1 rounded-lg border border-ink-100 bg-canvas p-5 text-left shadow-soft transition-all duration-250 hover:shadow-elevated focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500"
    >
      <div className="flex items-center gap-2 text-ink-500">
        {icon}
        <p className="font-display text-xl text-ink-900">{label}</p>
      </div>
      <p className="text-xs text-ink-500">{hint}</p>
      <div
        className={
          tone === "primary"
            ? "mt-2 h-0.5 w-8 rounded-full bg-gold-gradient"
            : "mt-2 h-0.5 w-8 rounded-full bg-ink-200"
        }
        aria-hidden
      />
    </a>
  );
}

function Arrival({
  name,
  reference,
  nights,
  vip,
}: {
  name: string;
  reference: string;
  nights: number;
  vip?: boolean;
}) {
  const initials = name
    .split(/[\s-]+/)
    .slice(0, 2)
    .map((p) => p[0])
    .join("");
  return (
    <a
      href={`/reservations`}
      className="flex items-center gap-3 px-6 py-4 transition-colors hover:bg-canvas-subtle/60"
    >
      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-canvas-subtle font-display text-base text-ink-700">
        {initials}
      </div>
      <div className="min-w-0 flex-1">
        <div className="flex items-center gap-2">
          <p className="truncate text-sm font-medium text-ink-900">{name}</p>
          {vip && <Badge variant="gold">VIP</Badge>}
        </div>
        <p className="text-xs text-ink-500">
          {reference} · {nights} nuits
        </p>
      </div>
    </a>
  );
}