"use client";

/**
 * M2-19 — Cartographie : plan d'étage cliquable.
 *
 * Affiche les chambres à leurs coordonnées `floor_plan_x` / `floor_plan_y`
 * sur un canvas SVG. Chaque chambre est un carré coloré selon son
 * statut. Clic = navigation vers la page détail.
 *
 * Le SVG est volontairement simple (pas de bibliothèque externe) — le
 * gérant peut voir où sont les chambres, cliquer pour aller à leur
 * fiche, et c'est tout. Pas de drag-and-drop, pas de zoom — un chantier
 * dédié si le besoin émerge.
 */

import * as React from "react";
import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import {
  PageHeader,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  Select,
} from "@/presentation/primitives";
import { useParams, useRouter } from "next/navigation";
import {
  type CartographyEntry,
  type RoomStatus,
} from "@hotel-erp/domain-types";
import { ROOM_STATUS_LABEL } from "@/features/room/domain/room";

const STATUS_BG: Record<RoomStatus, string> = {
  vacant_clean: "fill-emerald-500",
  vacant_dirty: "fill-amber-500",
  cleaning_in_progress: "fill-sky-500",
  occupied_clean: "fill-blue-500",
  occupied_dirty: "fill-rose-500",
  inspected: "fill-emerald-700",
  blocked: "fill-purple-500",
  out_of_service: "fill-zinc-500",
  out_of_order: "fill-zinc-800",
};

export function RoomCartographyPage() {
  const params = useParams<{ id: string }>();
  const establishmentId = params?.id as string | undefined;
  const router = useRouter();
  const { session } = useSessionContext();
  const [buildingFilter, setBuildingFilter] = React.useState("");

  const { data, isLoading } = useQuery<CartographyEntry[]>({
    queryKey: ["rooms-cartography", establishmentId, buildingFilter],
    queryFn: async () => {
      if (!session) return [];
      const client = createApiClient({ session });
      return (await client.rooms.cartography({
        establishment_id: establishmentId!,
        building: buildingFilter || undefined,
      })) as unknown as CartographyEntry[];
    },
    enabled: !!session && !!establishmentId,
  });

  if (isLoading) {
    return <PageSpinner label="Chargement de la cartographie…" />;
  }

  const items = data ?? [];
  const buildings = Array.from(
    new Set(items.map((i) => i.building).filter(Boolean)),
  ) as string[];

  if (items.length === 0) {
    return (
      <div className="space-y-6">
        <PageHeader
          kicker="Module 2"
          title="Cartographie"
          description="Plan des chambres par bâtiment et par étage."
        />
        <EmptyState
          title="Aucune chambre avec coordonnées"
          description="Définissez d'abord les coordonnées floor_plan_x / floor_plan_y de chaque chambre pour visualiser le plan."
        />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Module 2"
        title="Cartographie"
        description="Plan d'étage cliquable. Couleur = statut. Clic = détail chambre."
      />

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

      {Object.entries(
        items.reduce(
          (acc, item) => {
            const b = item.building ?? "Sans bâtiment";
            acc[b] = acc[b] ?? [];
            acc[b].push(item);
            return acc;
          },
          {} as Record<string, CartographyEntry[]>,
        ),
      ).map(([building, rooms]) => (
        <Card key={building}>
          <CardContent>
            <div className="px-2 pt-2 text-sm font-medium text-ink-900">
              {building}
            </div>
            <FloorPlan rooms={rooms} onSelect={(id) => router.push(`/rooms/${id}`)} />
          </CardContent>
        </Card>
      ))}
    </div>
  );
}

function FloorPlan({
  rooms,
  onSelect,
}: {
  rooms: CartographyEntry[];
  onSelect: (roomId: string) => void;
}) {
  // Calcul des dimensions du SVG basées sur les coordonnées max.
  const maxX = Math.max(...rooms.map((r) => r.x ?? 0), 100);
  const maxY = Math.max(...rooms.map((r) => r.y ?? 0), 100);

  return (
    <svg
      viewBox={`0 0 ${maxX + 100} ${maxY + 100}`}
      className="mt-3 h-96 w-full"
      role="img"
      aria-label="Plan d'étage cliquable"
    >
      <rect
        x={0}
        y={0}
        width={maxX + 100}
        height={maxY + 100}
        fill="none"
        stroke="currentColor"
        strokeWidth={1}
        className="text-ink-200"
      />
      {rooms.map((room) => {
        const x = (room.x ?? 0) + 10;
        const y = (room.y ?? 0) + 10;
        const w = 60;
        const h = 40;
        const rotation = parseInt(String(room.rotation ?? "0"), 10) || 0;
        return (
          <g
            key={room.room_id}
            transform={`rotate(${rotation} ${x + w / 2} ${y + h / 2})`}
            onClick={() => onSelect(room.room_id)}
            className="cursor-pointer"
            role="button"
            tabIndex={0}
          >
            <rect
              x={x}
              y={y}
              width={w}
              height={h}
              className={STATUS_BG[room.status as RoomStatus] ?? "fill-zinc-300"}
              rx={4}
            />
            <text
              x={x + w / 2}
              y={y + h / 2 + 4}
              textAnchor="middle"
              className="fill-canvas text-xs font-semibold pointer-events-none"
            >
              {room.number}
            </text>
            {room.is_pmr_accessible && (
              <text
                x={x + w - 4}
                y={y + 10}
                textAnchor="end"
                className="fill-canvas text-[8px] pointer-events-none"
              >
                ♿
              </text>
            )}
            <title>
              {room.number} — {ROOM_STATUS_LABEL[room.status as RoomStatus]}
            </title>
          </g>
        );
      })}
    </svg>
  );
}