"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { ArrowLeft, Sparkles, CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { useRoom } from "@/hooks/queries/use-rooms";
import { useMarkHousekeepingDone, useSetRoomStatus } from "@/hooks/mutations/use-room-mutations";
import { cn } from "@/lib/utils";
import { formatDateTime } from "@/lib/utils";
import type { RoomStatus } from "@hotel-erp/domain-types";

const STATUS_TINTS: Record<RoomStatus, string> = {
  vacant_clean: "bg-green-100 text-green-800",
  vacant_dirty: "bg-amber-100 text-amber-900",
  occupied_clean: "bg-blue-100 text-blue-900",
  occupied_dirty: "bg-rose-100 text-rose-900",
  out_of_order: "bg-gray-200 text-gray-700",
  out_of_service: "bg-gray-200 text-gray-700",
  blocked: "bg-purple-100 text-purple-900",
  inspected: "bg-teal-100 text-teal-900",
};

export default function HousekeepingPage() {
  const tH = useTranslations("room.housekeeping");
  const tStatus = useTranslations("room.status");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { data, isLoading, error } = useRoom(params.id);
  const markClean = useMarkHousekeepingDone();
  const setStatus = useSetRoomStatus();

  const room = data?.data;

  if (isLoading) {
    return (
      <div className="container-page">
        <PageSpinner />
      </div>
    );
  }
  if (error || !room) {
    return (
      <div className="container-page">
        <EmptyState variant="error" title={tc("error")} description={error?.message ?? "Not found"} />
      </div>
    );
  }

  const isCleanable = room.status !== "occupied_clean" && room.status !== "occupied_dirty";
  const alreadyClean = room.status === "vacant_clean" || room.status === "inspected";

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href={`/rooms/${room.id}/assign`}>
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">
            {tH("title")} — Chambre {room.number}
          </h1>
          <div className="mt-1 flex items-center gap-2 text-sm text-gray-500">
            <span>{room.type?.name ?? room.room_type_id}</span>
            {room.floor != null && <span>· Étage {room.floor}</span>}
            <span
              className={cn(
                "rounded-md px-2 py-0.5 text-xs font-medium",
                STATUS_TINTS[room.status],
              )}
            >
              {tStatus(room.status)}
            </span>
          </div>
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle>Action principale</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {alreadyClean ? (
              <div className="flex items-start gap-3 rounded-md border border-green-200 bg-green-50 p-3">
                <CheckCircle2 className="mt-0.5 h-5 w-5 text-green-600" />
                <div>
                  <p className="text-sm font-medium text-green-900">Chambre déjà propre</p>
                  <p className="mt-0.5 text-xs text-green-700">
                    Aucun ménage requis. Statut actuel: {tStatus(room.status)}.
                  </p>
                </div>
              </div>
            ) : (
              <Button
                className="w-full"
                size="lg"
                isLoading={markClean.isPending}
                onClick={() => markClean.mutate(room.id)}
                disabled={!isCleanable}
              >
                <Sparkles className="h-4 w-4" />
                {tH("markDone")}
              </Button>
            )}
            {!isCleanable && !alreadyClean && (
              <p className="text-xs text-amber-700">
                La chambre est actuellement occupée. Marquez d'abord le départ avant de faire le ménage.
              </p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Statuts alternatifs</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            <p className="text-xs text-gray-500">
              Marquez la chambre dans un état particulier hors cycle de ménage.
            </p>
            <div className="grid grid-cols-2 gap-1.5">
              {(
                [
                  "vacant_clean",
                  "vacant_dirty",
                  "out_of_order",
                  "out_of_service",
                  "blocked",
                  "inspected",
                ] as RoomStatus[]
              ).map((s) => (
                <Button
                  key={s}
                  variant="ghost"
                  size="sm"
                  disabled={room.status === s || setStatus.isPending}
                  onClick={() => setStatus.mutate({ id: room.id, status: s })}
                >
                  {tStatus(s)}
                </Button>
              ))}
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Informations</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Row label="Numéro" value={room.number} />
            <Row label="Bâtiment" value={room.building ?? "—"} />
            <Row label="Aile" value={room.wing ?? "—"} />
            <Row label="Étage" value={room.floor ?? "—"} />
            <Row
              label="Statut changé le"
              value={room.status_changed_at ? formatDateTime(room.status_changed_at) : "—"}
            />
            <Row
              label="Synchronisé le"
              value={room.synced_at ? formatDateTime(room.synced_at) : "—"}
            />
          </dl>
          <div className="mt-3 flex flex-wrap gap-1.5">
            {room.is_accessible_pmr && <Badge variant="info">PMR</Badge>}
            {room.is_connecting && <Badge variant="neutral">Communicante</Badge>}
            {room.is_assignable ? (
              <Badge variant="active">Distribuable</Badge>
            ) : (
              <Badge variant="draft">Non distribuable</Badge>
            )}
            {room.is_active ? (
              <Badge variant="active">Active</Badge>
            ) : (
              <Badge variant="archived">Inactive</Badge>
            )}
            {room.created_offline && <Badge variant="warning">Créée hors-ligne</Badge>}
          </div>
        </CardContent>
      </Card>

      <div className="flex justify-end">
        <Button variant="ghost" onClick={() => router.push("/rooms")}>
          Retour à la liste
        </Button>
      </div>
    </div>
  );
}

function Row({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div>
      <dt className="text-xs uppercase tracking-wide text-gray-500">{label}</dt>
      <dd className="text-sm text-gray-900">{value}</dd>
    </div>
  );
}
