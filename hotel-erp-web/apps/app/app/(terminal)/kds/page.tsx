"use client";

import { useState } from "react";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, Badge,
} from "@/presentation/primitives";
import { ChefHat, Clock, CheckCircle2, Flame, BedDouble } from "lucide-react";
import { useReverbChannel } from "@/application/realtime/reverb-provider";
import type { KitchenTicket, PaginatedResult } from "@hotel-erp/domain-types";

const STATUS_LABELS: Record<string, string> = {
  sent_to_kitchen: "À démarrer",
  in_preparation: "En cours",
  ready: "Prêt à servir",
  served: "Servi",
};

/**
 * Écran cuisine / bar — affichage pleine page pour les écrans muraux.
 * Auto-refresh 5s. Trier par urgence (âge).
 *
 * Wire-format : la réponse API est l'enveloppe paginée standard
 * (ADR-0005 — `{ data: KitchenTicket[], meta: { request_id, server_time } }`).
 * Une carte est rendue par ligne de production (la cuisine prépare un
 * article à la fois), pas par vente.
 */
export default function KdsPage() {
  return <KitchenDisplayPage />;
}

export function KitchenDisplayPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const [station, setStation] = useState<string>("");
  const qc = useQueryClient();

  // F4-T5 — subscribe to Reverb for kitchen line events. Primary
  // updates are event-driven; the 30s refetchInterval is a fallback
  // for missed events (e.g. when the WS is briefly disconnected).
  useReverbChannel(
    establishmentId ? `private-establishment.${establishmentId}` : null,
    {
      "kitchen.line.bumped": () => {
        qc.invalidateQueries({ queryKey: ["kds", establishmentId, station] });
      },
      "kitchen.line.served": () => {
        qc.invalidateQueries({ queryKey: ["kds", establishmentId, station] });
      },
      "kitchen.line.prepared": () => {
        qc.invalidateQueries({ queryKey: ["kds", establishmentId, station] });
      },
    },
  );

  const tickets = useQuery<PaginatedResult<KitchenTicket>>({
    queryKey: ["kds", establishmentId, station],
    queryFn: async (): Promise<PaginatedResult<KitchenTicket>> => {
      const client = createApiClient({ session });
      return client.pos.listKitchenTickets(station || undefined);
    },
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback only; primary updates via Reverb
  });

  const bump = useMutation({
    mutationFn: async (lineId: string) => {
      const client = createApiClient({ session });
      const res = await client.pos.bumpKitchenLine(lineId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["kds"] });
    },
  });

  const lines = tickets.data?.data ?? [];
  const stations = Array.from(new Set(lines.map((t) => t.station))).sort();
  const sorted = [...lines].sort((a, b) => b.age_seconds - a.age_seconds);

  const stationLabel = (s: string) => {
    if (s === "BAR" || s === "BARISTA") return "Bar";
    if (s === "KITCHEN" || s === "HOT_KITCHEN" || s === "COLD_KITCHEN") return "Cuisine";
    if (s === "PASTRY") return "Pâtisserie";
    return s;
  };

  return (
    <div className="min-h-screen bg-ink-900 p-6 text-ink-50">
      <header className="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <div className="rounded-md bg-gold-500 p-2 text-ink-900">
            <ChefHat className="h-6 w-6" />
          </div>
          <div>
            <h1 className="font-display text-2xl text-ink-50">Cuisine / Bar</h1>
            <p className="text-xs text-ink-400">
              {sorted.length} commande{sorted.length > 1 ? "s" : ""} en cours
            </p>
          </div>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() => setStation("")}
            className={`rounded-full px-4 py-1.5 text-sm font-medium transition-colors ${
              station === ""
                ? "bg-gold-500 text-ink-900"
                : "bg-ink-700 text-ink-300 hover:bg-ink-600"
            }`}
          >
            Toutes
          </button>
          {stations.map((s) => (
            <button
              key={s}
              type="button"
              onClick={() => setStation(s)}
              className={`rounded-full px-4 py-1.5 text-sm font-medium transition-colors ${
                station === s
                  ? "bg-gold-500 text-ink-900"
                  : "bg-ink-700 text-ink-300 hover:bg-ink-600"
              }`}
            >
              {stationLabel(s)}
            </button>
          ))}
        </div>
      </header>

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        {sorted.length === 0 && (
          <div className="col-span-full flex flex-col items-center gap-3 py-24 text-ink-400">
            <CheckCircle2 className="h-12 w-12" />
            <p className="text-lg">Aucune commande en cours</p>
            <p className="text-sm">Profitez-en pour réapprovisionner votre poste.</p>
          </div>
        )}

        {sorted.map((t) => {
          const isUrgent = t.age_seconds > 600; // 10 min
          const isReady = t.status === "ready";
          const ageMin = Math.floor(t.age_seconds / 60);
          const isRoomService = t.sale_channel === "ROOM_SERVICE";

          return (
            <Card
              key={t.id}
              className={`bg-ink-800 border-2 ${
                isReady
                  ? "border-emerald-500"
                  : isUrgent
                  ? "border-ruby-500 animate-pulse-slow"
                  : "border-ink-700"
              }`}
            >
              <div className="p-5">
                <div className="mb-3 flex items-center justify-between">
                  <div>
                    <p className="font-mono text-sm text-ink-300">{t.sale_number}</p>
                    {t.table_number && (
                      <p className="text-xs text-ink-400">Table {t.table_number}</p>
                    )}
                    {t.room_number && (
                      <p className="flex items-center gap-1 text-xs text-sky-400">
                        <BedDouble className="h-3 w-3" />
                        Chambre {t.room_number}
                      </p>
                    )}
                  </div>
                  <div className={`flex items-center gap-1 text-xs ${isUrgent ? "text-ruby-400" : "text-ink-300"}`}>
                    {isUrgent ? <Flame className="h-3.5 w-3.5" /> : <Clock className="h-3.5 w-3.5" />}
                    {ageMin} min
                  </div>
                </div>

                <div className="mb-4 flex items-baseline justify-between gap-2">
                  <p className="font-display text-xl text-ink-50">{t.item_name}</p>
                  <p className="text-sm text-ink-300">× {t.quantity}</p>
                </div>

                {t.modifiers.length > 0 && (
                  <div className="mb-3 flex flex-wrap gap-1">
                    {t.modifiers.map((m, i) => (
                      <span
                        key={`${m}-${i}`}
                        className="rounded-full bg-ink-700 px-2 py-0.5 text-xs text-ink-200"
                      >
                        {m}
                      </span>
                    ))}
                  </div>
                )}

                {t.notes && (
                  <div className="mb-3 rounded bg-amber-900/40 p-2 text-amber-200 text-xs">
                    ⚠ {t.notes}
                  </div>
                )}

                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <Badge variant={isReady ? "success" : isUrgent ? "danger" : "info"}>
                      {stationLabel(t.station)} · {STATUS_LABELS[t.status] ?? t.status}
                    </Badge>
                    {isRoomService && (
                      <Badge variant="muted" className="text-[10px]">
                        Room Service
                      </Badge>
                    )}
                  </div>
                  <button
                    type="button"
                    onClick={() => bump.mutate(t.id)}
                    disabled={t.status === "served"}
                    className={`rounded-md px-4 py-2 text-sm font-medium transition-colors ${
                      t.status === "served"
                        ? "cursor-not-allowed bg-ink-700 text-ink-400"
                        : isReady
                        ? "bg-emerald-500 text-ink-900 hover:bg-emerald-400"
                        : "bg-gold-500 text-ink-900 hover:bg-gold-400"
                    }`}
                  >
                    {t.status === "sent_to_kitchen" && "Démarrer"}
                    {t.status === "in_preparation" && "Marquer prêt"}
                    {t.status === "ready" && "Servi ✓"}
                  </button>
                </div>
              </div>
            </Card>
          );
        })}
      </div>
    </div>
  );
}
