"use client";

import type { Room, RoomStatus } from "@hotel-erp/domain-types";
import { cn } from "@hotel-erp/utils";
import { BedDouble, Plus, ArrowUpDown, LayoutGrid, List } from "lucide-react";
import Link from "next/link";
import * as React from "react";

import { useRoomList } from "./use-room-list";

import {
  PageHeader,
  Button,
  Input,
  Select,
  Badge,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
} from "@/presentation/primitives";


const STATUS_LABEL: Record<RoomStatus, { label: string; variant: "success" | "warning" | "info" | "danger" | "muted" | "gold" | "neutral" }> = {
  vacant_clean: { label: "Libre / Propre", variant: "success" },
  vacant_dirty: { label: "Libre / Sale", variant: "warning" },
  cleaning_in_progress: { label: "Ménage en cours", variant: "info" },
  occupied_clean: { label: "Occupée / Propre", variant: "info" },
  occupied_dirty: { label: "Occupée / Sale", variant: "warning" },
  inspected: { label: "Inspectée", variant: "gold" },
  blocked: { label: "Bloquée", variant: "danger" },
  out_of_service: { label: "Hors service", variant: "muted" },
  out_of_order: { label: "Hors d'usage", variant: "danger" },
};

export function RoomListPage() {
  const { data: rooms, isLoading, error } = useRoomList();
  const [view, setView] = React.useState<"grid" | "list">("grid");
  const [search, setSearch] = React.useState("");
  const [statusFilter, setStatusFilter] = React.useState<string>("");

  if (isLoading) return <PageSpinner label="Chargement des chambres…" />;
  if (error) {
    return (
      <EmptyState
        title="Erreur de chargement"
        description={error.message}
      />
    );
  }

  const items = rooms?.data ?? [];
  const filtered = items.filter((r) => {
    if (statusFilter && r.status !== statusFilter) return false;
    if (search && !r.number.toLowerCase().includes(search.toLowerCase())) return false;
    return true;
  });

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 2"
        title="Chambres"
        description="État en temps réel des chambres de l'établissement. Filtrez par statut, étage ou catégorie."
        actions={
          <>
            <Button
              variant="outline"
              leftIcon={<LayoutGrid className="h-4 w-4" />}
            >
              <Link href="/rooms/rack">Plan des chambres</Link>
            </Button>
            <Button
              variant="outline"
              leftIcon={<Plus className="h-4 w-4" />}
            >
              Nouvelle chambre
            </Button>
          </>
        }
      />

      {/* Toolbar */}
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex flex-1 items-center gap-3">
          <div className="relative max-w-sm flex-1">
            <input
              type="search"
              placeholder="Rechercher par numéro…"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3.5 text-sm placeholder:text-ink-400 transition-all duration-200 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
            />
          </div>
          <Select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="w-56"
          >
            <option value="">Tous les statuts</option>
            {Object.entries(STATUS_LABEL).map(([k, v]) => (
              <option key={k} value={k}>
                {v.label}
              </option>
            ))}
          </Select>
        </div>
        <div className="inline-flex rounded-md border border-ink-200 bg-canvas p-0.5">
          <button
            type="button"
            onClick={() => setView("grid")}
            aria-pressed={view === "grid"}
            className={cn(
              "inline-flex h-9 items-center gap-1.5 rounded px-3 text-xs font-medium tracking-tight transition-colors",
              view === "grid" ? "bg-ink-900 text-white" : "text-ink-500 hover:text-ink-900",
            )}
          >
            <LayoutGrid className="h-3.5 w-3.5" />
            Grille
          </button>
          <button
            type="button"
            onClick={() => setView("list")}
            aria-pressed={view === "list"}
            className={cn(
              "inline-flex h-9 items-center gap-1.5 rounded px-3 text-xs font-medium tracking-tight transition-colors",
              view === "list" ? "bg-ink-900 text-white" : "text-ink-500 hover:text-ink-900",
            )}
          >
            <List className="h-3.5 w-3.5" />
            Liste
          </button>
        </div>
      </div>

      {/* Result count */}
      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{filtered.length}</span> chambre{filtered.length > 1 ? "s" : ""}
        {statusFilter || search ? <> · filtré{filtered.length > 1 ? "s" : ""} sur {items.length}</> : null}
      </p>

      {/* Grid view */}
      {filtered.length === 0 ? (
        <EmptyState
          icon={<BedDouble className="h-6 w-6" />}
          title="Aucune chambre"
          description="Aucune chambre ne correspond à vos critères. Créez-en une pour commencer."
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Nouvelle chambre</Button>}
        />
      ) : view === "grid" ? (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {filtered.map((room) => (
            <RoomCard key={room.id} room={room} />
          ))}
        </div>
      ) : (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Chambre
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Étage
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Occupation
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {filtered.map((r) => (
                <tr key={r.id} className="transition-colors hover:bg-canvas-subtle/60">
                  <td className="px-6 py-4">
                    <p className="font-display text-xl text-ink-900">{r.number}</p>
                  </td>
                  <td className="px-6 py-4">
                    <Badge variant={STATUS_LABEL[r.status].variant}>{STATUS_LABEL[r.status].label}</Badge>
                  </td>
                  <td className="px-6 py-4 text-sm text-ink-700 tabular-nums">
                    {r.floor ?? "—"}
                  </td>
                  <td className="px-6 py-4 text-sm text-ink-700">
                    {r.max_occupancy} pers.
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </div>
  );
}

function RoomCard({ room }: { room: Room }) {
  const meta = STATUS_LABEL[room.status];
  return (
    <Link href={`/rooms/${room.id}`} className="block">
    <Card className="group cursor-pointer overflow-hidden">
      {/* Visual header — gold accent if VIP / inspected */}
      <div
        className={cn(
          "h-1.5",
          meta.variant === "gold" && "bg-gold-gradient",
          meta.variant === "success" && "bg-emerald-500",
          meta.variant === "warning" && "bg-amber-500",
          meta.variant === "info" && "bg-sky-500",
          meta.variant === "danger" && "bg-ruby-500",
          meta.variant === "muted" && "bg-ink-300",
          meta.variant === "neutral" && "bg-ink-300",
        )}
        aria-hidden
      />
      <CardContent className="p-6">
        <div className="flex items-start justify-between">
          <div>
            <p className="font-display text-display-sm text-ink-900 leading-none">
              {room.number}
            </p>
            <p className="mt-1 text-xs text-ink-500">
              Étage {room.floor ?? "—"} · {room.max_occupancy} pers.
            </p>
          </div>
          <Badge variant={meta.variant}>{meta.label}</Badge>
        </div>
        <div className="mt-4 flex items-center justify-between border-t border-ink-100 pt-3">
          <span className="text-xs text-ink-400">Dernière maj il y a 5 min</span>
          <ArrowUpDown className="h-3.5 w-3.5 text-ink-300 transition-colors group-hover:text-gold-600" />
        </div>
      </CardContent>
    </Card>
    </Link>
  );
}
