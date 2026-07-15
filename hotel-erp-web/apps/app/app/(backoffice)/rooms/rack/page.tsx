"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { ArrowLeft, BedDouble, RefreshCw } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Select } from "@/components/ui/input";
import { useRoomsRack } from "@/hooks/queries/use-rooms";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import { cn } from "@/lib/utils";
import type { RoomRackEntry, RoomStatus } from "@hotel-erp/domain-types";

const STATUS_TINTS: Record<RoomStatus, string> = {
  vacant_clean: "bg-green-100 border-green-300 text-green-900",
  vacant_dirty: "bg-amber-100 border-amber-300 text-amber-900",
  occupied_clean: "bg-blue-100 border-blue-300 text-blue-900",
  occupied_dirty: "bg-rose-100 border-rose-300 text-rose-900",
  out_of_order: "bg-gray-200 border-gray-400 text-gray-700",
  out_of_service: "bg-gray-200 border-gray-400 text-gray-700",
  blocked: "bg-purple-100 border-purple-300 text-purple-900",
  inspected: "bg-teal-100 border-teal-300 text-teal-900",
};

function todayIso(): string {
  return new Date().toISOString().slice(0, 10);
}

export default function RoomRackPage() {
  const t = useTranslations("room.rack");
  const tStatus = useTranslations("room.status");
  const tc = useTranslations("common");
  const { data: estResult } = useEstablishments({ per_page: 200 });
  const establishments = estResult?.data ?? [];

  const [establishmentId, setEstablishmentId] = React.useState("");
  const [date, setDate] = React.useState(todayIso());
  const [floor, setFloor] = React.useState<string>("");

  React.useEffect(() => {
    if (!establishmentId && establishments.length > 0) {
      setEstablishmentId(establishments[0]?.id ?? "");
    }
  }, [establishmentId, establishments]);

  const { data, isLoading, error, refetch, isRefetching } = useRoomsRack({
    establishment_id: establishmentId,
    date,
    floor: floor ? parseInt(floor, 10) : undefined,
  });

  const entries = (data?.data ?? []) as RoomRackEntry[];
  const floors = Array.from(
    new Set(
      entries
        .map((e) => e.floor)
        .filter((f): f is number => typeof f === "number"),
    ),
  ).sort((a, b) => a - b);

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/rooms">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="text-sm text-gray-500">{t("subtitle")}</p>
        </div>
      </div>

      <div className="flex flex-wrap items-end gap-3">
        <div className="flex flex-col gap-1">
          <label htmlFor="rack-establishment" className="text-xs font-medium text-gray-700">
            Établissement
          </label>
          <Select
            id="rack-establishment"
            value={establishmentId}
            onChange={(e) => setEstablishmentId(e.target.value)}
            className="w-56"
          >
            <option value="">—</option>
            {establishments.map((e) => (
              <option key={e.id} value={e.id}>
                {e.name}
              </option>
            ))}
          </Select>
        </div>
        <div className="flex flex-col gap-1">
          <label htmlFor="rack-date" className="text-xs font-medium text-gray-700">
            {t("date")}
          </label>
          <input
            id="rack-date"
            type="date"
            value={date}
            onChange={(e) => setDate(e.target.value)}
            className="h-10 rounded-md border border-gray-300 bg-white px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
          />
        </div>
        <div className="flex flex-col gap-1">
          <label htmlFor="rack-floor" className="text-xs font-medium text-gray-700">
            {t("floor")}
          </label>
          <Select
            id="rack-floor"
            value={floor}
            onChange={(e) => setFloor(e.target.value)}
            className="w-40"
          >
            <option value="">{t("allFloors")}</option>
            {floors.map((f) => (
              <option key={f} value={f}>
                {f}
              </option>
            ))}
          </Select>
        </div>
        <Button
          variant="ghost"
          size="sm"
          onClick={() => refetch()}
          disabled={isRefetching}
          className="self-end"
        >
          <RefreshCw className={cn("h-4 w-4", isRefetching && "animate-spin")} />
          {t("refresh")}
        </Button>
      </div>

      {!establishmentId ? (
        <EmptyState icon={BedDouble} title={t("noEstablishment")} />
      ) : isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={tc("error")} description={error.message} />
      ) : entries.length === 0 ? (
        <EmptyState icon={BedDouble} title={t("empty")} />
      ) : (
        <RackGrid entries={entries} tStatus={tStatus} />
      )}
    </div>
  );
}

function RackGrid({
  entries,
  tStatus,
}: {
  entries: RoomRackEntry[];
  tStatus: (key: RoomStatus) => string;
}) {
  // Group by floor
  const byFloor = new Map<number, RoomRackEntry[]>();
  for (const e of entries) {
    const key = e.floor ?? 0;
    if (!byFloor.has(key)) byFloor.set(key, []);
    byFloor.get(key)!.push(e);
  }
  const sortedFloors = Array.from(byFloor.keys()).sort((a, b) => a - b);

  return (
    <div className="space-y-6">
      {sortedFloors.map((f) => {
        const rooms = (byFloor.get(f) ?? []).slice().sort((a, b) =>
          a.number.localeCompare(b.number, "fr", { numeric: true }),
        );
        return (
          <div key={f}>
            <div className="mb-2 flex items-baseline justify-between">
              <h2 className="text-sm font-semibold text-gray-700">Étage {f || "—"}</h2>
              <span className="text-xs text-gray-500">{rooms.length} chambre(s)</span>
            </div>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
              {rooms.map((r) => (
                <Link
                  key={r.room_id}
                  href={`/rooms/${r.room_id}/assign`}
                  className="rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  title={`${r.number} — ${tStatus(r.status)}`}
                >
                  <Card
                    className={cn(
                      "h-full border transition-shadow hover:shadow",
                      STATUS_TINTS[r.status],
                    )}
                  >
                    <CardContent className="p-3">
                      <div className="text-base font-bold">{r.number}</div>
                      <div className="mt-1 text-[10px] uppercase tracking-wide opacity-80">
                        {tStatus(r.status)}
                      </div>
                      <div className="mt-1 text-[10px] opacity-70">{r.type_name}</div>
                      {r.guest_name && (
                        <div className="mt-1.5 truncate text-[11px] font-medium">{r.guest_name}</div>
                      )}
                    </CardContent>
                  </Card>
                </Link>
              ))}
            </div>
          </div>
        );
      })}
    </div>
  );
}
