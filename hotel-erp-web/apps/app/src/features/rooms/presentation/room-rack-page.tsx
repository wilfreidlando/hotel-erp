"use client";

/**
 * M2-18 — Vue "Room Rack" (plan des chambres color-codé).
 *
 * C'est l'écran que le gérant d'hôtel consulte en début de shift et
 * que la réceptionniste garde ouvert toute la journée. Toutes les
 * chambres, leur statut en code couleur, le client en place s'il y
 * a, la catégorie. Polling 5s tant que Reverb n'est pas branché
 * côté front (M2-22, chantier 16 Vague 1 a posé la chaîne de
 * notification côté back).
 *
 * Hiérarchie : bâtiment → étage → aile → numéro. Clic sur une
 * chambre = drawer de détail avec les actions directes
 * (changer statut, bloquer, surclasser).
 *
 * Permissions : la lecture du rack est ouverte à tous les rôles
 * exploitation. Les actions (statut, bloc, surclassement) sont
 * protégées au niveau des routes API par `require.permission:*`
 * — l'UI n'affiche le bouton que si l'utilisateur a la permission
 * (cf. `useHasPermission`).
 */

import { createApiClient } from "@hotel-erp/auth";
import type { RoomStatus, RoomRackEntry, RoomRackResponse, RoomCategory } from "@hotel-erp/domain-types";
import { queryKeys } from "@hotel-erp/query";
import { cn } from "@hotel-erp/utils";
import { useQuery, useQueryClient } from "@tanstack/react-query";

import { useHasPermission } from "@/application/rbac/usePermission";

import { BedDouble, AlertCircle, Lock, Sparkles, ArrowUpRight, Loader2 } from "lucide-react";
import Link from "next/link";
import * as React from "react";

import { useRoomRack, useChangeRoomCategory } from "../hooks-rack";
import { useChangeRoomStatus } from "./use-room-mutations";
import { useSessionContext } from "@/application/session/session-provider";

import { ROOM_STATUSES, ROOM_STATUS_LABEL } from "@/features/room/domain/room";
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
  PageHeader,
  Select,
  Modal,
} from "@/presentation/primitives";


// ─── Color code (Vol.1 §Module 2 — M2-18) ──────────────────────────────
// Réplique de la palette de RoomStatus::color() côté backend. On la
// duplique ici parce que les couleurs doivent s'appliquer comme
// classes Tailwind, pas comme valeurs hex inline (cohérence design
// system, accessibilité des couleurs).

const STATUS_DOT: Record<RoomStatus, string> = {
  vacant_clean: "bg-emerald-500",
  vacant_dirty: "bg-amber-600",
  cleaning_in_progress: "bg-sky-500",
  occupied_clean: "bg-blue-600",
  occupied_dirty: "bg-rose-500",
  inspected: "bg-emerald-700",
  blocked: "bg-purple-600",
  out_of_service: "bg-zinc-500",
  out_of_order: "bg-zinc-800",
};

const STATUS_BG: Record<RoomStatus, string> = {
  vacant_clean: "bg-emerald-50 border-emerald-300",
  vacant_dirty: "bg-amber-50 border-amber-300",
  cleaning_in_progress: "bg-sky-50 border-sky-300",
  occupied_clean: "bg-blue-50 border-blue-300",
  occupied_dirty: "bg-rose-50 border-rose-300",
  inspected: "bg-emerald-100 border-emerald-400",
  blocked: "bg-purple-50 border-purple-300",
  out_of_service: "bg-zinc-100 border-zinc-400",
  out_of_order: "bg-zinc-200 border-zinc-600",
};

const STATUS_TEXT: Record<RoomStatus, string> = {
  vacant_clean: "text-emerald-900",
  vacant_dirty: "text-amber-900",
  cleaning_in_progress: "text-sky-900",
  occupied_clean: "text-blue-900",
  occupied_dirty: "text-rose-900",
  inspected: "text-emerald-900",
  blocked: "text-purple-900",
  out_of_service: "text-zinc-700",
  out_of_order: "text-zinc-900",
};

export function RoomRackPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? null;
  const { data, isLoading, error } = useRoomRack({ establishmentId });

  // Extract the array + summary from the envelope (axios { data: ..., meta: ... }).
  const envelope = data as (RoomRackResponse & { meta?: { summary?: Record<string, number> } }) | null | undefined;
  const entries: RoomRackEntry[] = envelope?.data ?? [];
  const summary = envelope?.meta?.summary ?? {};

  // Buildings available.
  const buildings = React.useMemo(
    () => Array.from(new Set(entries.map((e) => e.building).filter(Boolean))) as string[],
    [entries],
  );
  const [buildingFilter, setBuildingFilter] = React.useState<string>("");
  const [selectedRoom, setSelectedRoom] = React.useState<RoomRackEntry | null>(null);

  const filtered = React.useMemo(
    () =>
      buildingFilter
        ? entries.filter((e) => e.building === buildingFilter)
        : entries,
    [entries, buildingFilter],
  );

  // Group by building > floor.
  const grouped = React.useMemo(() => {
    return filtered.reduce((acc, e) => {
      const b = e.building ?? "Sans bâtiment";
      const f = String(e.floor ?? "?");
      acc[b] = acc[b] ?? {};
      acc[b][f] = acc[b][f] ?? [];
      acc[b][f].push(e);
      return acc;
    }, {} as Record<string, Record<string, RoomRackEntry[]>>);
  }, [filtered]);

  if (isLoading) {
    return <PageSpinner label="Chargement du plan des chambres…" />;
  }

  if (error) {
    return (
      <EmptyState
        title="Erreur de chargement du rack"
        description={(error).message}
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 2"
        title="Plan des chambres"
        description="Vue d'ensemble en temps réel. Code couleur par statut — la chambre change d'état, le code change."
        actions={
          <div className="flex gap-2">
            <Button
              variant="outline"
              size="sm"
              leftIcon={<BedDouble className="h-4 w-4" />}
            >
              <Link href="/rooms">Liste</Link>
            </Button>
            <Button
              variant="outline"
              size="sm"
              leftIcon={<Sparkles className="h-4 w-4" />}
            >
              <Link href="/rooms/cleaning">Ménage</Link>
            </Button>
          </div>
        }
      />

      {/* Status summary (M2-18) — color-coded counts at the top */}
      <Card>
        <CardHeader>
          <CardTitle>État du parc</CardTitle>
          <CardDescription>
            {Object.values(summary).reduce((a, b) => a + b, 0)} chambres au total
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-3 gap-3 md:grid-cols-5 lg:grid-cols-9">
            {ROOM_STATUSES.map((s) => {
              const count = summary[s] ?? 0;
              if (count === 0) return null;
              return (
                <div
                  key={s}
                  className={cn(
                    "rounded-md border px-3 py-2.5 text-center",
                    STATUS_BG[s],
                  )}
                >
                  <div className="flex items-center justify-center gap-1.5 text-xs font-medium uppercase tracking-wider">
                    <span className={cn("h-2 w-2 rounded-full", STATUS_DOT[s])} />
                    <span className={cn(STATUS_TEXT[s])}>
                      {ROOM_STATUS_LABEL[s]}
                    </span>
                  </div>
                  <div
                    className={cn(
                      "mt-1 font-display text-2xl tabular-nums",
                      STATUS_TEXT[s],
                    )}
                  >
                    {count}
                  </div>
                </div>
              );
            })}
          </div>
        </CardContent>
      </Card>

      {/* Building filter */}
      {buildings.length > 1 && (
        <div className="flex items-center gap-3">
          <label className="text-xs uppercase tracking-wider text-ink-500">
            Bâtiment
          </label>
          <Select
            value={buildingFilter}
            onChange={(e) => setBuildingFilter(e.target.value)}
            className="w-48"
          >
            <option value="">Tous ({buildings.length})</option>
            {buildings.map((b) => (
              <option key={b} value={b}>
                {b}
              </option>
            ))}
          </Select>
        </div>
      )}

      {/* Rooms grid grouped by building / floor */}
      {Object.keys(grouped).length === 0 ? (
        <EmptyState
          title="Aucune chambre"
          description="Créez d'abord des chambres dans la page Chambres."
        />
      ) : (
        Object.entries(grouped).map(([building, floors]) => (
          <div key={building} className="space-y-3">
            <h2 className="font-display text-lg text-ink-900">
              {building}
            </h2>
            {Object.entries(floors).map(([floor, rooms]) => (
              <Card key={`${building}-${floor}`}>
                <CardHeader>
                  <CardTitle className="text-sm">
                    Étage {floor === "?" ? "?" : floor}
                  </CardTitle>
                  <CardDescription className="text-xs">
                    {rooms.length} chambre{rooms.length > 1 ? "s" : ""}
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
                    {rooms.map((room) => (
                      <RoomTile
                        key={room.room_id}
                        room={room}
                        onSelect={() => setSelectedRoom(room)}
                      />
                    ))}
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        ))
      )}

      {selectedRoom && (
        <RoomDetailDialog
          room={selectedRoom}
          onClose={() => setSelectedRoom(null)}
        />
      )}
    </div>
  );
}

// ─── Room tile — single room in the grid ──────────────────────────────

function RoomTile({
  room,
  onSelect,
}: {
  room: RoomRackEntry;
  onSelect: () => void;
}) {
  return (
    <button
      type="button"
      onClick={onSelect}
      className={cn(
        "group flex flex-col items-start gap-1 rounded-md border p-2.5 text-left transition-all",
        "hover:scale-[1.02] hover:shadow-elevated",
        STATUS_BG[room.status],
      )}
      aria-label={`Chambre ${room.number} — ${ROOM_STATUS_LABEL[room.status]}`}
    >
      <div className="flex w-full items-center justify-between">
        <span
          className={cn(
            "font-mono text-sm font-semibold tracking-tight",
            STATUS_TEXT[room.status],
          )}
        >
          {room.number}
        </span>
        <span
          className={cn("h-2 w-2 rounded-full", STATUS_DOT[room.status])}
          title={ROOM_STATUS_LABEL[room.status]}
        />
      </div>
      {room.category_name && (
        <span
          className={cn("truncate text-[10px] uppercase tracking-wider", STATUS_TEXT[room.status])}
        >
          {room.category_name}
        </span>
      )}
      {room.guest_name && (
        <span className="line-clamp-1 w-full text-[11px] text-ink-900">
          {room.guest_name}
        </span>
      )}
      {room.is_pmr_accessible && (
        <span className="text-[10px] text-blue-700">♿ PMR</span>
      )}
    </button>
  );
}

// ─── Room detail dialog ────────────────────────────────────────────────

function RoomDetailDialog({
  room,
  onClose,
}: {
  room: RoomRackEntry;
  onClose: () => void;
}) {
  const canChangeStatus = useHasPermission("establishment.room.change_status");
  const canBlock = useHasPermission("establishment.room.block");
  const canUpgrade = useHasPermission("establishment.config.update");
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const changeCategory = useChangeRoomCategory();
  const [upgradeOpen, setUpgradeOpen] = React.useState(false);
  const [targetCategoryId, setTargetCategoryId] = React.useState<string>("");

  // Load categories for the upgrade select.
  const { data: categoriesData } = useQuery({
    queryKey: [...queryKeys.rooms.all, "categories-for-upgrade", session?.establishmentId],
    queryFn: async () => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.roomCategories.list({});
      return res.data ?? [];
    },
    enabled: !!session && upgradeOpen,
  });

  const targetCategory = (categoriesData ?? []).find(
    (c: RoomCategory) => c.id === targetCategoryId,
  );
  const changeStatus = useChangeRoomStatus();

  return (
    <>
      <Modal title={`Chambre ${room.number}`} onClose={onClose}>
        <div className="space-y-4">
          <div
            className={cn(
              "flex items-center gap-3 rounded-md border px-3 py-2.5",
              STATUS_BG[room.status],
            )}
          >
            <span
              className={cn("h-3 w-3 rounded-full", STATUS_DOT[room.status])}
            />
            <div className="flex-1">
              <div
                className={cn(
                  "text-sm font-semibold",
                  STATUS_TEXT[room.status],
                )}
              >
                {ROOM_STATUS_LABEL[room.status]}
              </div>
              {room.category_name && (
                <div className="text-xs text-ink-700">
                  Catégorie : {room.category_name}
                </div>
              )}
            </div>
            {room.is_pmr_accessible && (
              <Badge variant="info">♿ PMR</Badge>
            )}
          </div>

          {room.guest_name && (
            <div className="rounded-md border border-ink-200 bg-canvas-subtle p-3 text-sm">
              <div className="text-xs uppercase tracking-wider text-ink-500">
                Client en place
              </div>
              <div className="mt-1 font-medium text-ink-900">{room.guest_name}</div>
              {room.check_out_date && (
                <div className="text-xs text-ink-600">
                  Départ prévu {room.check_out_date}
                </div>
              )}
            </div>
          )}

          {/* Actions — visibility gated by RBAC */}
          <div className="grid grid-cols-2 gap-2">
            {canChangeStatus && (
              <Button
                variant="outline"
                size="sm"
                onClick={() => {
                  changeStatus.mutate(
                    { id: room.room_id, status: "vacant_clean" },
                    {
                      onSuccess: () => {
                        toast.success("Chambre marquée propre.");
                        onClose();
                      },
                      onError: (err: Error) => toast.error(err.message),
                    },
                  );
                }}
                disabled={changeStatus.isPending}
              >
                {changeStatus.isPending ? (
                  <Loader2 className="h-3.5 w-3.5 animate-spin" />
                ) : null}
                Marquer propre
              </Button>
            )}
            {canBlock && (
              <Button
                variant="outline"
                size="sm"
                leftIcon={<Lock className="h-3.5 w-3.5" />}
                onClick={() => {
                  window.location.href = `/rooms/${room.room_id}#block`;
                  onClose();
                }}
              >
                Bloquer
              </Button>
            )}
            {canUpgrade && (
              <Button
                variant="gold"
                size="sm"
                leftIcon={<ArrowUpRight className="h-3.5 w-3.5" />}
                onClick={() => setUpgradeOpen(true)}
                className="col-span-2"
              >
                Surclasser / changer de catégorie
              </Button>
            )}
            {!canChangeStatus && !canBlock && !canUpgrade && (
              <div className="col-span-2 rounded-md border border-ink-200 bg-canvas-subtle p-3 text-xs text-ink-600">
                <AlertCircle className="mr-1 inline h-3.5 w-3.5" />
                Vous n&apos;avez aucune action directe sur les chambres. Demandez à
                votre administrateur si une permission vous manque.
              </div>
            )}
          </div>
        </div>
      </Modal>

      {upgradeOpen && (
        <Modal title="Changer la catégorie" onClose={() => setUpgradeOpen(false)}>
          <div className="space-y-4">
            <p className="text-sm text-ink-700">
              Chambre <strong>{room.number}</strong> ({room.category_name ?? "sans catégorie"}).
              Le tarif convenu des réservations existantes n&apos;est pas modifié
              (M3-11).
            </p>
            <Select
              value={targetCategoryId}
              onChange={(e) => setTargetCategoryId(e.target.value)}
              className="w-full"
            >
              <option value="">— Choisir une catégorie —</option>
              {(categoriesData ?? []).map((c: RoomCategory) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </Select>
            {targetCategory && (
              <div className="rounded-md border border-ink-200 bg-canvas-subtle p-3 text-sm">
                <div className="text-xs uppercase tracking-wider text-ink-500">
                  Tarif de base
                </div>
                <div className="mt-1 font-display text-lg tabular-nums">
                  {targetCategory.base_rate}
                </div>
              </div>
            )}
            <div className="flex justify-end gap-2">
              <Button
                variant="ghost"
                onClick={() => setUpgradeOpen(false)}
              >
                Annuler
              </Button>
              <Button
                variant="primary"
                disabled={!targetCategoryId || changeCategory.isPending}
                onClick={() => {
                  changeCategory.mutate(
                    {
                      room_id: room.room_id,
                      new_category_id: targetCategoryId,
                      reason: "Surclassement depuis le room rack",
                    },
                    {
                      onSuccess: () => {
                        toast.success("Catégorie modifiée.");
                        setUpgradeOpen(false);
                        void qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
                        onClose();
                      },
                      onError: (err: Error) => toast.error(err.message),
                    },
                  );
                }}
              >
                {changeCategory.isPending ? "En cours…" : "Confirmer"}
              </Button>
            </div>
          </div>
        </Modal>
      )}
    </>
  );
}