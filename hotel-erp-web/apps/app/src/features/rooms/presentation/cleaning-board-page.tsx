"use client";

/**
 * M2-20/21 — Vue "Cleaning Board" (état du jour pour la gouvernante).
 *
 * Liste des chambres en transition housekeeping :
 *  - `vacant_dirty` : sale, ménage à venir
 *  - `cleaning_in_progress` : ménage en cours
 *
 * Actions directes : "Marquer fait" → `POST /rooms/{id}/housekeeping/done`.
 * Le bouton appelle `MarkHousekeepingDoneAction` qui bascule la
 * chambre en `vacant_clean` ou `vacant_inspected` selon politique.
 *
 * Vol.1 §Module 2 : le circuit physique de la gouvernante — par
 * bâtiment, par étage, par numéro. C'est l'ordre de la tournée.
 */

import { createApiClient } from "@hotel-erp/auth";
import type { CleaningBoardEntry, RoomStatus } from "@hotel-erp/domain-types";
import { queryKeys } from "@hotel-erp/query";
import { cn } from "@hotel-erp/utils";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { CheckCircle2, Loader2, BedDouble, AlertCircle } from "lucide-react";
import * as React from "react";

import { useCleaningBoard } from "../hooks-rack";

import { useHasPermission } from "@/application/rbac/usePermission";
import { useSessionContext } from "@/application/session/session-provider";
import {
  ROOM_STATUS_LABEL,
} from "@/features/room/domain/room";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
  PageHeader,
  useToast,
} from "@/presentation/primitives";


const STATUS_DOT: Record<RoomStatus, string> = {
  vacant_clean: "bg-emerald-500",
  vacant_dirty: "bg-amber-500",
  cleaning_in_progress: "bg-sky-500",
  occupied_clean: "bg-blue-600",
  occupied_dirty: "bg-rose-500",
  inspected: "bg-emerald-700",
  blocked: "bg-purple-600",
  out_of_service: "bg-zinc-500",
  out_of_order: "bg-zinc-800",
};

export function CleaningBoardPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? null;
  const { data, isLoading, error } = useCleaningBoard({ establishmentId });
  // Pas de filtre bâtiment pour l'instant — le backend retourne
  // toutes les chambres sans discriminateur. Le hook `useCleaningBoard`
  // supporte l'argument `building` pour évolution future.
  const [buildingFilter] = React.useState("");
  void buildingFilter;

  if (isLoading) return <PageSpinner label="Chargement du tableau de ménage…" />;
  if (error) {
    return (
      <EmptyState
        title="Erreur de chargement"
        description={(error).message}
      />
    );
  }

  const allRooms: CleaningBoardEntry[] = (data as { data?: CleaningBoardEntry[] } | undefined)?.data ?? [];

  const filtered = allRooms;

  // Group by building.
  const byBuilding = filtered.reduce((acc, r) => {
    const b = ((/^([A-Z])/.exec(r.number))?.[1]) ?? "?";
    acc[b] = acc[b] ?? [];
    acc[b].push(r);
    return acc;
  }, {} as Record<string, CleaningBoardEntry[]>);

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 2"
        title="Tableau de ménage"
        description="Chambres en attente de ménage ou en cours. Cochez au fur et à mesure de la tournée."
        actions={
          <Button
            variant="outline"
            size="sm"
            leftIcon={<BedDouble className="h-4 w-4" />}
          >
            <a href="/rooms/rack">← Plan des chambres</a>
          </Button>
        }
      />

      {/* Summary by status */}
      <div className="grid grid-cols-2 gap-3">
        <SummaryCard
          status="vacant_dirty"
          count={allRooms.filter((r) => r.status === "vacant_dirty").length}
          label="À faire"
        />
        <SummaryCard
          status="cleaning_in_progress"
          count={allRooms.filter((r) => r.status === "cleaning_in_progress").length}
          label="En cours"
        />
      </div>

      {allRooms.length === 0 ? (
        <EmptyState
          title="Tout est propre"
          description="Aucune chambre en attente de ménage."
        />
      ) : (
        Object.entries(byBuilding).map(([building, rooms]) => (
          <Card key={building}>
            <CardHeader>
              <CardTitle>Bâtiment {building}</CardTitle>
              <CardDescription>
                {rooms.length} chambre{rooms.length > 1 ? "s" : ""} à traiter
              </CardDescription>
            </CardHeader>
            <CardContent>
              <ul className="divide-y divide-ink-100">
                {rooms.map((room) => (
                  <CleaningRow
                    key={room.room_id}
                    room={room}
                  />
                ))}
              </ul>
            </CardContent>
          </Card>
        ))
      )}
    </div>
  );
}

function SummaryCard({
  status,
  count,
  label,
}: {
  status: RoomStatus;
  count: number;
  label: string;
}) {
  return (
    <div
      className={cn(
        "flex items-center gap-3 rounded-md border p-4",
        status === "vacant_dirty"
          ? "border-amber-300 bg-amber-50"
          : "border-sky-300 bg-sky-50",
      )}
    >
      <span className={cn("h-3 w-3 rounded-full", STATUS_DOT[status])} />
      <div>
        <div className="text-xs uppercase tracking-wider text-ink-500">
          {label}
        </div>
        <div
          className={cn(
            "font-display text-2xl tabular-nums",
            status === "vacant_dirty" ? "text-amber-900" : "text-sky-900",
          )}
        >
          {count}
        </div>
      </div>
    </div>
  );
}

function CleaningRow({ room }: { room: CleaningBoardEntry }) {
  const canMark = useHasPermission("establishment.room.change_status");
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const markDone = useMutation({
    mutationFn: async () => {
      if (!session) throw new Error("No session");
      const client = createApiClient({ session });
      const res = await client.rooms.markHousekeepingDone(room.room_id);
      return res.data;
    },
    onSuccess: () => {
      toast.success(`Chambre ${room.number} marquée propre.`);
      void qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
    },
    onError: (err) => toast.error(err.message),
  });

  return (
    <li className="flex items-center gap-3 py-3">
      <span
        className={cn(
          "h-3 w-3 flex-shrink-0 rounded-full",
          STATUS_DOT[room.status],
        )}
      />
      <div className="flex-1">
        <div className="font-mono text-base font-semibold text-ink-900">
          {room.number}
          {room.floor !== null && (
            <span className="ml-2 text-xs text-ink-500">
              Étage {room.floor}
            </span>
          )}
        </div>
        <div className="text-xs text-ink-600">
          {ROOM_STATUS_LABEL[room.status]}
          {room.housekeeping_minutes_required > 0 && (
            <span className="ml-2">
              · {room.housekeeping_minutes_required} min
            </span>
          )}
          {room.blocked_reason && (
            <span className="ml-2 text-purple-700">
              · bloqué ({room.blocked_reason})
            </span>
          )}
        </div>
      </div>
      {canMark ? (
        <Button
          variant="primary"
          size="sm"
          leftIcon={
            markDone.isPending ? (
              <Loader2 className="h-3.5 w-3.5 animate-spin" />
            ) : (
              <CheckCircle2 className="h-3.5 w-3.5" />
            )
          }
          onClick={() => markDone.mutate()}
          disabled={markDone.isPending}
        >
          Marquer fait
        </Button>
      ) : (
        <Badge variant="muted">
          <AlertCircle className="mr-1 inline h-3 w-3" />
          Permission ménage
        </Badge>
      )}
    </li>
  );
}