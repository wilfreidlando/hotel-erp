"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { BedDouble, Plus, RefreshCw, User } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Select } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { useRooms } from "@/hooks/queries/use-rooms";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import { cn } from "@/lib/utils";
import type { Room, RoomStatus } from "@hotel-erp/domain-types";

const STATUS_FILTERS: Array<RoomStatus | "all"> = [
  "all",
  "vacant_clean",
  "vacant_dirty",
  "occupied_clean",
  "occupied_dirty",
  "out_of_order",
  "out_of_service",
  "blocked",
  "inspected",
];

const STATUS_TINTS: Record<RoomStatus, string> = {
  vacant_clean: "bg-green-50 text-green-800 border-green-200",
  vacant_dirty: "bg-amber-50 text-amber-900 border-amber-200",
  occupied_clean: "bg-blue-50 text-blue-900 border-blue-200",
  occupied_dirty: "bg-rose-50 text-rose-900 border-rose-200",
  out_of_order: "bg-gray-100 text-gray-700 border-gray-300",
  out_of_service: "bg-gray-100 text-gray-700 border-gray-300",
  blocked: "bg-purple-50 text-purple-900 border-purple-200",
  inspected: "bg-teal-50 text-teal-900 border-teal-200",
};

export default function RoomsListPage() {
  const t = useTranslations("room.list");
  const tRack = useTranslations("room.rack");
  const tc = useTranslations("common");
  const tStatus = useTranslations("room.status");
  const tr = useTranslations("room.card");
  const { data: estResult } = useEstablishments({ per_page: 200 });
  const establishments = estResult?.data ?? [];

  const [establishmentId, setEstablishmentId] = React.useState("");
  const [status, setStatus] = React.useState<"" | RoomStatus>("");
  const [floor, setFloor] = React.useState("");

  React.useEffect(() => {
    if (!establishmentId && establishments.length > 0) {
      setEstablishmentId(establishments[0]?.id ?? "");
    }
  }, [establishmentId, establishments]);

  const { data, isLoading, error, refetch, isRefetching } = useRooms({
    establishment_id: establishmentId || undefined,
    status: status || undefined,
    floor: floor ? parseInt(floor, 10) : undefined,
  });

  const items = data?.data ?? [];
  const floors = Array.from(
    new Set(items.map((r) => r.floor).filter((f): f is number => typeof f === "number")),
  ).sort((a, b) => a - b);

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button asChild variant="outline">
            <Link href="/rooms/rack">
              <BedDouble className="h-4 w-4" />
              {tRack("title")}
            </Link>
          </Button>
          <Button>
            <Plus className="h-4 w-4" />
            {t("new")}
          </Button>
        </div>
      </div>

      <div className="flex flex-wrap items-center gap-2">
        <Select
          value={establishmentId}
          onChange={(e) => setEstablishmentId(e.target.value)}
          aria-label="Établissement"
          className="w-56"
        >
          <option value="">{tc("all")}</option>
          {establishments.map((e) => (
            <option key={e.id} value={e.id}>
              {e.name}
            </option>
          ))}
        </Select>
        <Select
          value={status}
          onChange={(e) => setStatus(e.target.value as RoomStatus | "")}
          aria-label={tc("status")}
          className="w-48"
        >
          <option value="">{tc("all")}</option>
          {STATUS_FILTERS.filter((s): s is RoomStatus => s !== "all").map((s) => (
            <option key={s} value={s}>
              {tStatus(s)}
            </option>
          ))}
        </Select>
        <Select
          value={floor}
          onChange={(e) => setFloor(e.target.value)}
          aria-label="Étage"
          className="w-32"
        >
          <option value="">{tc("all")}</option>
          {floors.map((f) => (
            <option key={f} value={f}>
              {f}
            </option>
          ))}
        </Select>
        <Button variant="ghost" size="sm" onClick={() => refetch()} disabled={isRefetching}>
          <RefreshCw className={cn("h-4 w-4", isRefetching && "animate-spin")} />
          {tc("retry")}
        </Button>
      </div>

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={tc("error")} description={error.message} />
      ) : items.length === 0 ? (
        <EmptyState
          icon={BedDouble}
          title={t("empty")}
          action={
            <Button>
              <Plus className="h-4 w-4" />
              {t("new")}
            </Button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((r) => (
            <RoomCard key={r.id} room={r} />
          ))}
        </div>
      )}
    </div>
  );
}

function RoomCard({ room }: { room: Room }) {
  const tStatus = useTranslations("room.status");
  const tr = useTranslations("room.card");
  return (
    <Link
      href={`/rooms/${room.id}/assign`}
      className="rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
    >
      <Card className="transition-shadow hover:shadow-md">
        <CardContent className="py-4">
          <div className="flex items-start justify-between gap-2">
            <div>
              <div className="font-semibold text-gray-900">{tr("roomNumber", { number: room.number })}</div>
              <div className="mt-0.5 text-xs text-gray-500">
                {room.type?.name ?? room.room_type_id}
                {room.floor != null && ` · ${tr("floor", { floor: room.floor })}`}
                {room.building && ` · ${room.building}`}
              </div>
            </div>
            <span
              className={cn(
                "rounded-md border px-2 py-0.5 text-xs font-medium",
                STATUS_TINTS[room.status],
              )}
            >
              {tStatus(room.status)}
            </span>
          </div>
          <div className="mt-3 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
            {room.is_accessible_pmr && <Badge variant="info">{tr("pmr")}</Badge>}
            {room.is_connecting && <Badge variant="neutral">{tr("connecting")}</Badge>}
            {!room.is_assignable && <Badge variant="draft">{tr("notAssignable")}</Badge>}
            {!room.is_active && <Badge variant="archived">{tr("inactive")}</Badge>}
          </div>
        </CardContent>
      </Card>
    </Link>
  );
}
