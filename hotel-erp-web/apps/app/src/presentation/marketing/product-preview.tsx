"use client";

import * as React from "react";
import {
  BedDouble,
  CheckCircle2,
  ChevronRight,
  KeyRound,
  Search,
  Sparkles,
  TrendingUp,
  Users,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";

/**
 * ProductPreview — pure-CSS mockup of the rooms dashboard.
 *
 * Renders a stylized "floating" preview tile with:
 *   - a sidebar rail (collapsed, brand-color)
 *   - a search header
 *   - 4 KPI tiles in a 2×2 grid
 *   - 4 room cards in a list
 *
 * All visual, no backend — used in the marketing hero to give
 * the page visual weight without relying on a stock photo.
 * The styling matches the real `<RoomListPage>` so the
 * illustration is recognisable as "the actual product".
 */
export function ProductPreview() {
  return (
    <div className="relative">
      {/* Floating glow */}
      <div
        aria-hidden
        className="absolute -inset-4 rounded-3xl bg-gold-500/10 blur-2xl"
      />

      {/* Browser frame */}
      <div className="relative overflow-hidden rounded-2xl border border-ivory/10 bg-canvas shadow-[0_30px_80px_-20px_rgba(0,0,0,0.5)]">
        {/* Title bar */}
        <div className="flex items-center gap-2 border-b border-ink-100 bg-canvas-subtle/40 px-4 py-2.5">
          <span className="h-2.5 w-2.5 rounded-full bg-ruby-400/70" />
          <span className="h-2.5 w-2.5 rounded-full bg-gold-400/70" />
          <span className="h-2.5 w-2.5 rounded-full bg-emerald-400/70" />
          <div className="ml-3 flex flex-1 items-center gap-2 rounded-md bg-canvas px-3 py-1 text-[10px] text-ink-500">
            <Search className="h-3 w-3" />
            <span className="font-mono">maison.app/dashboard</span>
          </div>
        </div>

        {/* App body */}
        <div className="grid grid-cols-[44px_1fr] bg-canvas">
          {/* Mini sidebar */}
          <aside className="flex flex-col items-center gap-3 border-r border-ink-100 bg-ink-950 py-4">
            <span className="flex h-7 w-7 items-center justify-center rounded-md bg-gold-500 text-ink-950">
              <Sparkles className="h-3.5 w-3.5" />
            </span>
            <span className="h-px w-5 bg-ivory/10" />
            <RailIcon><BedDouble className="h-3.5 w-3.5" /></RailIcon>
            <RailIcon><Users className="h-3.5 w-3.5" /></RailIcon>
            <RailIcon><KeyRound className="h-3.5 w-3.5" /></RailIcon>
            <RailIcon><TrendingUp className="h-3.5 w-3.5" /></RailIcon>
          </aside>

          {/* Main content */}
          <div className="space-y-3 p-4">
            {/* Header */}
            <div className="flex items-center justify-between">
              <div>
                <p className="text-[10px] font-medium uppercase tracking-wider text-ink-500">
                  Tableau de bord
                </p>
                <p className="font-display text-base text-ink-900">Hôtel Sunrise Étoile</p>
              </div>
              <span className="rounded-md bg-ink-900 px-2 py-1 text-[9px] font-medium uppercase tracking-wider text-gold-300">
                Vue live
              </span>
            </div>

            {/* KPIs */}
            <div className="grid grid-cols-2 gap-2">
              <MiniKpi label="Chambres" value="48" hint="34 prêtes" tone="default" />
              <MiniKpi label="Occupation" value="72 %" hint="+8% hier" tone="info" />
              <MiniKpi label="Arrivées" value="12" hint="dont 4 VIP" tone="success" />
              <MiniKpi label="RevPAR" value="184 €" hint="vs 162€ sem. -1" tone="gold" />
            </div>

            {/* Room list */}
            <div className="space-y-1.5">
              <MiniRoom row={201} category="Suite" status="clean" guest="— M. Lefèvre" />
              <MiniRoom row={202} category="Deluxe" status="clean" guest="Mme Tanaka" />
              <MiniRoom row={203} category="Deluxe" status="occupied" guest="M. Rivera" />
              <MiniRoom row={204} category="Standard" status="dirty" />
            </div>

            <div className="flex items-center justify-between pt-1">
              <span className="text-[10px] text-ink-500">Synchronisé offline · il y a 2s</span>
              <span className="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700">
                <CheckCircle2 className="h-3 w-3" />
                100% offline-ready
              </span>
            </div>
          </div>
        </div>
      </div>

      {/* Floating badge top-right */}
      <div className="absolute -right-2 -top-2 hidden rotate-6 rounded-md border border-gold-200 bg-canvas px-2.5 py-1.5 text-[9px] font-semibold uppercase tracking-wider text-gold-700 shadow-soft sm:block">
        <Sparkles className="mr-1 inline h-2.5 w-2.5" />
        Offline-first
      </div>
      {/* Floating badge bottom-left */}
      <div className="absolute -bottom-2 -left-2 hidden -rotate-3 rounded-md border border-ink-100 bg-canvas px-2.5 py-1.5 text-[9px] font-semibold uppercase tracking-wider text-ink-700 shadow-soft sm:block">
        <span className="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-emerald-500" />
        SLA 99,9 %
      </div>
    </div>
  );
}

function RailIcon({ children }: { children: React.ReactNode }) {
  return (
    <span className="flex h-7 w-7 items-center justify-center rounded-md text-ivory/50 transition-colors hover:bg-ivory/5 hover:text-ivory">
      {children}
    </span>
  );
}

function MiniKpi({
  label,
  value,
  hint,
  tone,
}: {
  label: string;
  value: string;
  hint: string;
  tone: "default" | "info" | "success" | "gold";
}) {
  return (
    <div
      className={cn(
        "rounded-md border p-2.5",
        tone === "info" && "border-ink-900 bg-ink-950 text-ivory",
        tone === "success" && "border-emerald-200 bg-emerald-50",
        tone === "gold" && "border-gold-200 bg-gold-50",
        tone === "default" && "border-ink-100 bg-canvas-subtle/40",
      )}
    >
      <p
        className={cn(
          "text-[9px] font-medium uppercase tracking-wider",
          tone === "info" ? "text-ivory/60" : "text-ink-500",
        )}
      >
        {label}
      </p>
      <p
        className={cn(
          "mt-0.5 font-display text-lg tabular-nums",
          tone === "info" ? "text-gold-300" : "text-ink-900",
        )}
      >
        {value}
      </p>
      <p
        className={cn(
          "text-[9px]",
          tone === "info" ? "text-ivory/50" : "text-ink-500",
        )}
      >
        {hint}
      </p>
    </div>
  );
}

function MiniRoom({
  row,
  category,
  status,
  guest,
}: {
  row: number;
  category: string;
  status: "clean" | "occupied" | "dirty" | "inspected";
  guest?: string;
}) {
  const statusMap: Record<typeof status, { label: string; cls: string }> = {
    clean: { label: "Propre", cls: "bg-emerald-50 text-emerald-700 border-emerald-200" },
    occupied: { label: "Occupée", cls: "bg-ink-900 text-ivory border-ink-900" },
    dirty: { label: "À nettoyer", cls: "bg-ruby-50 text-ruby-700 border-ruby-200" },
    inspected: { label: "Inspectée", cls: "bg-gold-50 text-gold-700 border-gold-200" },
  };
  const s = statusMap[status];
  return (
    <div className="flex items-center gap-3 rounded-md border border-ink-100 bg-canvas px-3 py-2">
      <span className="flex h-7 w-7 items-center justify-center rounded-md bg-canvas-subtle font-mono text-[10px] font-semibold text-ink-700">
        {row}
      </span>
      <div className="flex-1 min-w-0">
        <p className="text-[11px] font-medium text-ink-900">{category}</p>
        <p className="text-[9px] text-ink-500">{guest ?? "—"}</p>
      </div>
      <span
        className={cn(
          "rounded-full border px-2 py-0.5 text-[9px] font-medium",
          s.cls,
        )}
      >
        {s.label}
      </span>
      <ChevronRight className="h-3 w-3 text-ink-400" />
    </div>
  );
}
