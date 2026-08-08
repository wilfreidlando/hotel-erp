"use client";

import { useState } from "react";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, Badge, Button,
} from "@/presentation/primitives";
import { ChefHat, Bell, Clock, CheckCircle2, Flame } from "lucide-react";
import { formatDuration } from "@/presentation/formatters";
import { useReverbChannel } from "@/application/realtime/reverb-provider";
import { queryKeys } from "@hotel-erp/query";
import type { KitchenTicket } from "@hotel-erp/domain-types";

const STATUS_LABELS: Record<string, string> = {
  open: "À démarrer",
  in_progress: "En cours",
  ready: "Prêt à servir",
  served: "Servi",
};

/**
 * Écran cuisine / bar — affichage pleine page pour les écrans muraux.
 * Auto-refresh 5s. Trier par urgence (âge).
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

  const tickets = useQuery<KitchenTicket[]>({
    queryKey: ["kds", establishmentId, station],
    queryFn: async (): Promise<KitchenTicket[]> => {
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

  const stations = Array.from(new Set((tickets.data ?? []).map((t) => t.station))).sort();
  const sorted = (tickets.data ?? []).sort((a, b) => b.age_seconds - a.age_seconds);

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
                  </div>
                  <div className={`flex items-center gap-1 text-xs ${isUrgent ? "text-ruby-400" : "text-ink-300"}`}>
                    {isUrgent ? <Flame className="h-3.5 w-3.5" /> : <Clock className="h-3.5 w-3.5" />}
                    {ageMin} min
                  </div>
                </div>

                <div className="mb-4 space-y-1">
                  {t.items.map((line, idx) => (
                    <div key={`${line.line_id}-${idx}`} className="flex items-baseline justify-between gap-2">
                      <p className="font-display text-xl text-ink-50">{line.item_name}</p>
                      <p className="text-sm text-ink-300">× {line.quantity}</p>
                    </div>
                  ))}
                </div>

                {t.items.some((line) => line.modifiers.length > 0) && (
                  <div className="mb-3 flex flex-wrap gap-1">
                    {t.items.flatMap((line) => line.modifiers).map((m, i) => (
                      <span
                        key={`${m}-${i}`}
                        className="rounded-full bg-ink-700 px-2 py-0.5 text-xs text-ink-200"
                      >
                        {m}
                      </span>
                    ))}
                  </div>
                )}

                {t.items.some((line) => line.notes) && (
                  <div className="mb-3 space-y-1">
                    {t.items
                      .filter((line) => line.notes)
                      .map((line) => (
                        <div
                          key={line.line_id}
                          className="rounded bg-amber-900/40 p-2 text-amber-200 text-xs"
                        >
                          ⚠ {line.notes}
                        </div>
                      ))}
                  </div>
                )}

                <div className="flex items-center justify-between">
                  <Badge variant={isReady ? "success" : isUrgent ? "danger" : "info"}>
                    {stationLabel(t.station)} · {STATUS_LABELS[t.status]}
                  </Badge>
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
                    {t.status === "open" && "Démarrer"}
                    {t.status === "in_progress" && "Marquer prêt"}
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
