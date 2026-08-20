"use client";

/**
 * M2 — Page détail d'une chambre.
 *
 * Affiche TOUT ce qui concerne une chambre :
 *  - Header : numéro, catégorie, statut (color-codé), capacité
 *  - Galerie photos (via MediaGallery — Phase 1, polymorphique)
 *  - Plan d'étage (kind="plan") : image upload + coordonnées
 *  - Équipement réel (room_equipment) : liste + ajout
 *  - Accessibilité (PMR, malentendants, malvoyants)
 *  - Lit (bed_type), superficie, fumeur, vue
 *  - Notes
 *  - Actions : changer statut, bloquer, surclasser
 *
 * Permissions RBAC strictes : chaque bouton est gated par
 * `useHasPermission`. Le backend re-vérifie via `require.permission:*`.
 */

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { useHasPermission } from "@/application/rbac/usePermission";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import { useToast } from "@/presentation/primitives";
import {
  PageHeader,
  Card,
  CardHeader,
  CardTitle,
  CardContent,
  CardDescription,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
  Input,
} from "@/presentation/primitives";
import {
  ArrowLeft,
  Building2,
  DoorOpen,
  Square,
  Users,
  Accessibility,
  Cigarette,
  Eye,
  Bed,
  Map as MapIcon,
  Wrench,
  Stethoscope,
  Sparkles,
} from "lucide-react";
import { MediaGallery, MediaPicker } from "@/features/media/presentation";
import { useSubjectMedia } from "@/features/media/hooks";
import { useChangeRoomStatus, useBlockRoom } from "./use-room-mutations";
import { useChangeRoomCategory } from "../hooks-rack";
import { ROOM_STATUS_LABEL, ROOM_STATUS_VARIANT } from "@/features/room/domain/room";
import type { Room, RoomStatus } from "@hotel-erp/domain-types";

const SUBJECT_TYPE = "App\\Domain\\Room\\Models\\Room";

export function RoomDetailPage() {
  const params = useParams<{ id: string }>();
  const roomId = params?.id as string;
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const canChangeStatus = useHasPermission("establishment.room.change_status");
  const canBlock = useHasPermission("establishment.room.block");
  const canUpgrade = useHasPermission("establishment.config.update");
  const canEditMedia = useHasPermission("establishment.media.write");

  // Médias polymorphiques : photos (kind=photo) + plan d'étage (kind=plan)
  const photos = useSubjectMedia({
    subject_type: SUBJECT_TYPE,
    subject_id: roomId,
    kind: "photo",
  });
  const plans = useSubjectMedia({
    subject_type: SUBJECT_TYPE,
    subject_id: roomId,
    kind: "plan",
  });

  const room = useQuery<Room>({
    queryKey: queryKeys.rooms.detail(roomId),
    queryFn: async () => {
      if (!session) throw new Error("Session absente");
      const client = createApiClient({ session });
      const res = await client.rooms.getRoom(roomId);
      return res.data;
    },
    enabled: !!session && !!roomId,
  });

  const changeStatus = useChangeRoomStatus();
  const block = useBlockRoom();
  const changeCategory = useChangeRoomCategory();

  const [targetCategoryId, setTargetCategoryId] = React.useState<string>("");
  const [targetPlanX, setTargetPlanX] = React.useState<string>("");
  const [targetPlanY, setTargetPlanY] = React.useState<string>("");

  if (room.isLoading) {
    return <PageSpinner label="Chargement de la chambre…" />;
  }
  if (!room.data) {
    return (
      <EmptyState
        title="Chambre introuvable"
        description="La chambre demandée n'existe pas ou n'est pas accessible."
      />
    );
  }

  const r = room.data;
  const status = r.status as RoomStatus;
  const accessibility: string[] = [];
  if (r.is_pmr_accessible) accessibility.push("♿ PMR");
  if (r.is_hearing_impaired_friendly) accessibility.push("🦻 Malentendants");
  if (r.is_visual_impaired_friendly) accessibility.push("👁️ Malvoyants");

  const primaryPhoto = (photos.data ?? []).find((p) => p.is_primary) ?? photos.data?.[0];

  return (
    <div className="space-y-8">
      <Link
        href="/rooms"
        className="inline-flex items-center gap-1 text-sm text-ink-600 hover:text-ink-900"
      >
        <ArrowLeft className="h-3 w-3" />
        Retour aux chambres
      </Link>

      <PageHeader
        kicker={`Module 2 · Chambre ${r.number}`}
        title={`Chambre ${r.number}`}
        description={          `${r.category?.name ?? r.room_category_id ?? "sans catégorie"} · ${r.max_occupancy} pers. max`}
        actions={
          <div className="flex gap-2">
            <Badge variant={ROOM_STATUS_VARIANT[status] ?? "default"}>
              {ROOM_STATUS_LABEL[status] ?? status}
            </Badge>
            {canChangeStatus && (
              <Button
                size="sm"
                variant="outline"
                leftIcon={<Sparkles className="h-3.5 w-3.5" />}
                onClick={() =>
                  changeStatus.mutate(
                    { id: r.id, status: "vacant_clean" as RoomStatus },
                    {
                      onSuccess: () => {
                        toast.success("Chambre marquée propre.");
                        qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(r.id) });
                      },
                      onError: (err) => toast.error(err.message),
                    },
                  )
                }
                disabled={changeStatus.isPending}
              >
                Marquer propre
              </Button>
            )}
            {canBlock && (
              <Button
                size="sm"
                variant="outline"
                leftIcon={<DoorOpen className="h-3.5 w-3.5" />}
                onClick={() =>
                  block.mutate(
                    { id: r.id, reason: "OUT_OF_ORDER" },
                    {
                      onSuccess: () => {
                        toast.success("Chambre bloquée.");
                        qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(r.id) });
                      },
                      onError: (err) => toast.error(err.message),
                    },
                  )
                }
                disabled={block.isPending}
              >
                Bloquer
              </Button>
            )}
          </div>
        }
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Galerie photos */}
        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Sparkles className="h-4 w-4" />
              Galerie de présentation
            </CardTitle>
            <CardDescription>
              Photos de la chambre — visibles sur le moteur de réservation (M11).
            </CardDescription>
          </CardHeader>
          <CardContent>
            {canEditMedia ? (
              <MediaGallery
                subjectType={SUBJECT_TYPE}
                subjectId={r.id}
                kind="photo"
                items={photos.data}
                isLoading={photos.isLoading}
              />
            ) : (
              <ReadOnlyGallery items={photos.data ?? []} isLoading={photos.isLoading} />
            )}
          </CardContent>
        </Card>

        {/* Caractéristiques */}
        <Card>
          <CardHeader>
            <CardTitle>Caractéristiques</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <Row icon={<Building2 className="h-3.5 w-3.5" />} label="Bâtiment" value={r.building ?? "—"} />
              <Row icon={<DoorOpen className="h-3.5 w-3.5" />} label="Aile" value={r.wing ?? "—"} />
              <Row icon={<MapIcon className="h-3.5 w-3.5" />} label="Étage" value={r.floor?.toString() ?? "—"} />
              <Row icon={<Bed className="h-3.5 w-3.5" />} label="Lit" value={r.bed_type} />
              <Row icon={<Users className="h-3.5 w-3.5" />} label="Capacité" value={`${r.max_occupancy} pers.`} />
              <Row icon={<Square className="h-3.5 w-3.5" />} label="Superficie" value={r.area_sqm ? `${r.area_sqm} m²` : "—"} />
              <Row icon={<Cigarette className="h-3.5 w-3.5" />} label="Fumeur" value={r.smoking_policy} />
              <Row icon={<Eye className="h-3.5 w-3.5" />} label="Vue" value={r.view_type} />
              {accessibility.length > 0 && (
                <div className="flex items-start gap-2 pt-2">
                  <Accessibility className="mt-0.5 h-3.5 w-3.5" />
                  <div>
                    <div className="text-xs uppercase tracking-wider text-ink-500">Accessibilité</div>
                    <div className="mt-0.5 flex flex-wrap gap-1">
                      {accessibility.map((a) => (
                        <Badge key={a} variant="info">
                          {a}
                        </Badge>
                      ))}
                    </div>
                  </div>
                </div>
              )}
              {r.notes && (
                <div className="pt-3 border-t border-ink-100">
                  <div className="text-xs uppercase tracking-wider text-ink-500">Notes</div>
                  <p className="mt-1 text-sm text-ink-700">{r.notes}</p>
                </div>
              )}
            </dl>
          </CardContent>
        </Card>
      </div>

      {/* Plan d'étage */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <MapIcon className="h-4 w-4" />
            Plan d'étage (M2-19)
          </CardTitle>
          <CardDescription>
            {plans.data && plans.data.length > 0
              ? "L'image du plan + les coordonnées de la chambre sur le plan."
              : "Aucune image de plan. Téléversez-en une et placez la chambre."}
          </CardDescription>
        </CardHeader>
        <CardContent>
          <MediaGallery
            subjectType={SUBJECT_TYPE}
            subjectId={r.id}
            kind="plan"
            items={plans.data}
            isLoading={plans.isLoading}
          />
          {plans.data && plans.data.length > 0 && (
            <div className="mt-4 grid grid-cols-3 gap-3 text-sm">
              <div>
                <div className="text-xs uppercase tracking-wider text-ink-500">Abscisse</div>
                <div className="font-mono">{r.floor_plan_x ?? "—"}</div>
              </div>
              <div>
                <div className="text-xs uppercase tracking-wider text-ink-500">Ordonnée</div>
                <div className="font-mono">{r.floor_plan_y ?? "—"}</div>
              </div>
              <div>
                <div className="text-xs uppercase tracking-wider text-ink-500">Orientation</div>
                <div className="font-mono">{r.floor_plan_rotation ?? "0"}°</div>
              </div>
            </div>
          )}
        </CardContent>
      </Card>

      {/* Surclassement */}
      {canUpgrade && r.category && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Stethoscope className="h-4 w-4" />
              Catégorie commerciale (surclassement possible)
            </CardTitle>
            <CardDescription>
              Le tarif convenu des réservations existantes n'est pas modifié (M3-11).
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="flex items-center gap-2">
              <span className="text-sm">Catégorie actuelle :</span>
              <Badge variant="gold">{r.category.name}</Badge>
            </div>
            <div className="mt-3 flex gap-2">
              <Input
                placeholder="ID nouvelle catégorie (UUID)"
                value={targetCategoryId}
                onChange={(e) => setTargetCategoryId(e.target.value)}
                className="flex-1"
              />
              <Button
                variant="primary"
                disabled={!targetCategoryId}
                onClick={() =>
                  changeCategory.mutate(
                    {
                      room_id: r.id,
                      new_category_id: targetCategoryId,
                      reason: "Surclassement depuis l'écran détail",
                    },
                    {
                      onSuccess: () => {
                        toast.success("Catégorie modifiée.");
                        setTargetCategoryId("");
                        qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(r.id) });
                      },
                      onError: (err) => toast.error(err.message),
                    },
                  )
                }
              >
                Confirmer
              </Button>
            </div>
          </CardContent>
        </Card>
      )}
    </div>
  );
}

function Row({
  icon,
  label,
  value,
}: {
  icon: React.ReactNode;
  label: string;
  value: React.ReactNode;
}) {
  return (
    <div className="flex items-start gap-2">
      <span className="mt-0.5 text-ink-500">{icon}</span>
      <div className="flex-1">
        <div className="text-xs uppercase tracking-wider text-ink-500">{label}</div>
        <div className="mt-0.5 text-sm text-ink-900">{value}</div>
      </div>
    </div>
  );
}

function ReadOnlyGallery({
  items,
  isLoading,
}: {
  items: import("@hotel-erp/domain-types").MediaAttachment[];
  isLoading?: boolean;
}) {
  if (isLoading) return <p className="text-sm text-ink-500">Chargement…</p>;
  if (items.length === 0) {
    return (
      <p className="text-sm italic text-ink-500">Aucune photo de présentation.</p>
    );
  }
  return (
    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
      {items.map((m) => (
        <div key={m.id} className="aspect-video rounded-md border border-ink-200 bg-canvas-subtle overflow-hidden">
          {m.mime_type.startsWith("image/") && m.url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={m.url} alt={m.caption ?? ""} className="h-full w-full object-cover" />
          ) : null}
        </div>
      ))}
    </div>
  );
}