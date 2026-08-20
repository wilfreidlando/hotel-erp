"use client";

import type { Room, RoomStatus } from "@hotel-erp/domain-types";
import { cn } from "@hotel-erp/utils";
import { BedDouble, Plus, LayoutGrid, List } from "lucide-react";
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
  PageError,
  DataTable,
} from "@/presentation/primitives";
import { ROOM_STATUS_LABELS } from "@/presentation/status/status-labels";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { ROOM_STATUS_VARIANT } from "@/features/room/domain/room";

const ROOM_STATUSES = Object.keys(ROOM_STATUS_LABELS) as RoomStatus[];

export function RoomListPage() {
  const { data: rooms, isLoading, error, refetch } = useRoomList();
  const [view, setView] = React.useState<"grid" | "list">("grid");
  const [search, setSearch] = React.useState("");
  const [statusFilter, setStatusFilter] = React.useState<string>("");

  if (isLoading) return <PageSpinner label="Chargement des chambres…" />;
  if (error) {
    return (
      <PageError
        kind="load"
        description={friendlyApiMessage(error, "le chargement des chambres")}
        onRetry={() => void refetch()}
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
              asChild
            >
              <Link href="/rooms/rack">Plan des chambres</Link>
            </Button>
            <Button
              variant="primary"
              leftIcon={<Plus className="h-4 w-4" />}
            >
              Nouvelle chambre
            </Button>
          </>
        }
      />

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex flex-1 items-center gap-3">
          <Input
            type="search"
            placeholder="Rechercher par numéro…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="max-w-sm"
          />
          <Select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="w-56"
          >
            <option value="">Tous les statuts</option>
            {ROOM_STATUSES.map((k) => (
              <option key={k} value={k}>
                {ROOM_STATUS_LABELS[k]}
              </option>
            ))}
          </Select>
        </div>
        <div
          role="group"
          aria-label="Mode d'affichage"
          className="inline-flex rounded-md border border-ink-200 bg-canvas p-0.5"
        >
          <button
            type="button"
            onClick={() => setView("grid")}
            aria-pressed={view === "grid"}
            className={cn(
              "inline-flex h-9 items-center gap-1.5 rounded px-3 text-xs font-medium tracking-tight transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500",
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
              "inline-flex h-9 items-center gap-1.5 rounded px-3 text-xs font-medium tracking-tight transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500",
              view === "list" ? "bg-ink-900 text-white" : "text-ink-500 hover:text-ink-900",
            )}
          >
            <List className="h-3.5 w-3.5" />
            Liste
          </button>
        </div>
      </div>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{filtered.length}</span> chambre
        {filtered.length > 1 ? "s" : ""}
        {statusFilter || search ? (
          <> · filtré{filtered.length > 1 ? "s" : ""} sur {items.length}</>
        ) : null}
      </p>

      {filtered.length === 0 ? (
        <EmptyState
          icon={<BedDouble className="h-6 w-6" />}
          title="Aucune chambre"
          description="Aucune chambre ne correspond à vos critères. Créez-en une pour commencer."
          action={
            <Button leftIcon={<Plus className="h-4 w-4" />}>Nouvelle chambre</Button>
          }
        />
      ) : view === "grid" ? (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {filtered.map((room) => (
            <RoomCard key={room.id} room={room} />
          ))}
        </div>
      ) : (
        <Card>
          <DataTable<Room>
            rowKey={(r) => r.id}
            columns={[
              {
                key: "number",
                header: "Chambre",
                cell: (r) => (
                  <p className="font-display text-xl tabular-nums text-ink-900">{r.number}</p>
                ),
              },
              {
                key: "status",
                header: "Statut",
                cell: (r) => (
                  <Badge variant={ROOM_STATUS_VARIANT[r.status] ?? "neutral"}>
                    {ROOM_STATUS_LABELS[r.status]}
                  </Badge>
                ),
              },
              {
                key: "floor",
                header: "Étage",
                align: "right",
                cell: (r) => (
                  <span className="font-mono tabular-nums">{r.floor ?? "—"}</span>
                ),
              },
              {
                key: "occupancy",
                header: "Occupation",
                align: "right",
                cell: (r) => <span>{r.max_occupancy} pers.</span>,
              },
            ]}
            rows={filtered}
          />
        </Card>
      )}
    </div>
  );
}

function RoomCard({ room }: { room: Room }) {
  const variant = ROOM_STATUS_VARIANT[room.status] ?? "neutral";
  return (
    <Link href={`/rooms/${room.id}`} className="block">
      <Card className="group cursor-pointer overflow-hidden">
        <div
          className={cn(
            "h-1.5",
            variant === "success" && "bg-emerald-500",
            variant === "warning" && "bg-amber-500",
            variant === "info" && "bg-sky-500",
            variant === "danger" && "bg-ruby-500",
          )}
          aria-hidden
        />
        <CardContent className="p-6">
          <div className="flex items-start justify-between">
            <div>
              <p className="font-display text-display-sm tabular-nums text-ink-900 leading-none">
                {room.number}
              </p>
              <p className="mt-1 text-xs text-ink-500">
                Étage {room.floor ?? "—"} · {room.max_occupancy} pers.
              </p>
            </div>
            <Badge variant={variant}>{ROOM_STATUS_LABELS[room.status]}</Badge>
          </div>
          <div className="mt-4 flex items-center justify-between border-t border-ink-100 pt-3">
            <span className="text-xs text-ink-400">Dernière mise à jour il y a 5 min</span>
            <LayoutGrid className="h-3.5 w-3.5 text-ink-300 transition-colors group-hover:text-gold-600" />
          </div>
        </CardContent>
      </Card>
    </Link>
  );
}