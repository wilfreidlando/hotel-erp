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
  Select,
  PageError,
  Spinner,
  useToast,
} from "@/presentation/primitives";
import { friendlyApiMessage, useApiError } from "@/presentation/use-api-error";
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
  Stethoscope,
  Sparkles,
} from "lucide-react";
import { MediaGallery } from "@/features/media/presentation";
import { useSubjectMedia } from "@/features/media/hooks";
import { useChangeRoomStatus, useBlockRoom } from "./use-room-mutations";
import { useChangeRoomCategory } from "../hooks-rack";
import { ROOM_STATUS_LABEL, ROOM_STATUS_VARIANT } from "@/features/room/domain/room";
import type { Room, RoomStatus } from "@hotel-erp/domain-types";

const SUBJECT_TYPE = "App\\Domain\\Room\\Models\\Room";

const ACCESSIBILITY_ICONS = {
  pmr: "♿ PMR",
  hearing: "🦻 Malentendants",
  visual: "👁️ Malvoyant",
} as const;

export function RoomDetailPage() {
  const params = useParams<{ id: string }>();
  const roomId = params?.id as string;
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const { showError, friendlyMessage } = useApiError();

  const canChangeStatus = useHasPermission("establishment.room.change_status");
  const canBlock = useHasPermission("establishment.room.block");
  const canUpgrade = useHasPermission("establishment.config.update");
  const canEditMedia = useHasPermission("establishment.media.write");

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

  const categories = useQuery({
    queryKey: [...queryKeys.rooms.all, "categories", session?.establishmentId],
    queryFn: async () => {
      if (!session) return { data: [] as import("@hotel-erp/domain-types").RoomCategory[] };
      const client = createApiClient({ session });
      return client.roomCategories.list({});
    },
    enabled: !!session && canUpgrade,
  });

  const [targetCategoryId, setTargetCategoryId] = React.useState<string>("");
  const [targetPlanX, setTargetPlanX] = React.useState<string>("");
  const [targetPlanY, setTargetPlanY] = React.useState<string>("");

  if (room.isLoading) {
    return <PageSpinner label="Chargement de la chambre…" />;
  }
  if (room.isError) {
    return (
      <PageError
        kind="load"
        description={friendlyMessage(room.error, "le chargement de la chambre")}
        onRetry={() => void room.refetch()}
      />
    );
  }
  if (!room.data) {
    return (
      <EmptyState
        title="Chambre introuvable"
        description="La chambre demandée n'existe pas ou n'est pas accessible."
        action={
          <Button asChild variant="primary">
            <Link href="/rooms">Voir toutes les chambres</Link>
          </Button>
        }
      />
    );
  }

  const r = room.data;
  const status = r.status as RoomStatus;
  const accessibility: string[] = [];
  if (r.is_pmr_accessible) accessibility.push(ACCESSIBILITY_ICONS.pmr);
  if (r.is_hearing_impaired_friendly) accessibility.push(ACCESSIBILITY_ICONS.hearing);
  if (r.is_visual_impaired_friendly) accessibility.push(ACCESSIBILITY_ICONS.visual);

  const primaryPhoto = (photos.data ?? []).find((p) => p.is_primary) ?? photos.data?.[0];
  const categoryOptions = categories.data?.data ?? [];
  const currentCategory = categoryOptions.find((c) => c.id === r.room_category_id);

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
        description={`${currentCategory?.name ?? "sans catégorie"} · ${r.max_occupancy} pers. max`}
        actions={
          <div className="flex gap-2">
            <Badge variant={ROOM_STATUS_VARIANT[status] ?? "neutral"}>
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
                      onError: (err) => showError(err, "le changement de statut"),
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
                      onError: (err) => showError(err, "le blocage de la chambre"),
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
              Photos de la chambre — visibles sur le moteur de réservation.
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
              <Row icon={<Building2 className="h-3.5 w-3.5" />} label="Bâtiment" value={r.building ?? "Non renseigné"} />
              <Row icon={<DoorOpen className="h-3.5 w-3.5" />} label="Aile" value={r.wing ?? "Non renseignée"} />
              <Row icon={<MapIcon className="h-3.5 w-3.5" />} label="Étage" value={r.floor?.toString() ?? "Non renseigné"} />
              <Row icon={<Bed className="h-3.5 w-3.5" />} label="Lit" value={r.bed_type ?? "Non renseigné"} />
              <Row icon={<Users className="h-3.5 w-3.5" />} label="Capacité" value={`${r.max_occupancy} pers.`} />
              <Row icon={<Square className="h-3.5 w-3.5" />} label="Superficie" value={r.area_sqm ? `${r.area_sqm} m²` : "Non renseignée"} />
              <Row icon={<Cigarette className="h-3.5 w-3.5" />} label="Fumeur" value={r.smoking_policy ?? "Non renseigné"} />
              <Row icon={<Eye className="h-3.5 w-3.5" />} label="Vue" value={r.view_type ?? "Non renseignée"} />
              {accessibility.length > 0 && (
                <div className="flex items-start gap-2 pt-2">
                  <Accessibility className="mt-0.5 h-3.5 w-3.5 text-ink-500" />
                  <div>
                    <div className="text-xs uppercase tracking-wider text-ink-500">Accessibilité</div>
                    <div className="mt-0.5 flex flex-wrap gap-1">
                      {accessibility.map((a) => (
                        <Badge key={a} variant="info">{a}</Badge>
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
            Plan d'étage
          </CardTitle>
          <CardDescription>
            {plans.data && plans.data.length > 0
              ? "Image du plan et position de la chambre."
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
                <div className="font-mono tabular-nums">{r.floor_plan_x ?? "—"}</div>
              </div>
              <div>
                <div className="text-xs uppercase tracking-wider text-ink-500">Ordonnée</div>
                <div className="font-mono tabular-nums">{r.floor_plan_y ?? "—"}</div>
              </div>
              <div>
                <div className="text-xs uppercase tracking-wider text-ink-500">Orientation</div>
                <div className="font-mono tabular-nums">{r.floor_plan_rotation ?? "0"}°</div>
              </div>
            </div>
          )}
        </CardContent>
      </Card>

      {/* Surclassement */}
      {canUpgrade && currentCategory && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Stethoscope className="h-4 w-4" />
              Catégorie commerciale (surclassement possible)
            </CardTitle>
            <CardDescription>
              Le tarif convenu des réservations existantes n'est pas modifié.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="flex items-center gap-2">
              <span className="text-sm">Catégorie actuelle :</span>
              <Badge variant="gold">{currentCategory.name}</Badge>
            </div>
            <div className="mt-3 flex gap-2">
              <Select
                value={targetCategoryId}
                onChange={(e) => setTargetCategoryId(e.target.value)}
                className="flex-1"
              >
                <option value="">Choisir une nouvelle catégorie…</option>
                {categoryOptions
                  .filter((c) => c.id !== currentCategory.id)
                  .map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
              </Select>
              <Button
                variant="primary"
                disabled={!targetCategoryId}
                isLoading={changeCategory.isPending}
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
                      onError: (err) => showError(err, "le changement de catégorie"),
                    },
                  )
                }
              >
                Confirmer
              </Button>
            </div>
            <div className="mt-3 grid grid-cols-2 gap-2 text-xs text-ink-500">
              <div>
                <span className="uppercase tracking-wider">Nouvelle abscisse</span>
                <Input
                  type="number"
                  value={targetPlanX}
                  onChange={(e) => setTargetPlanX(e.target.value)}
                  placeholder="X"
                />
              </div>
              <div>
                <span className="uppercase tracking-wider">Nouvelle ordonnée</span>
                <Input
                  type="number"
                  value={targetPlanY}
                  onChange={(e) => setTargetPlanY(e.target.value)}
                  placeholder="Y"
                />
              </div>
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
  if (isLoading) {
    return (
      <div className="flex items-center gap-2 text-sm text-ink-500">
        <Spinner size={14} /> Chargement des photos…
      </div>
    );
  }
  if (items.length === 0) {
    return (
      <p className="text-sm italic text-ink-500">Aucune photo de présentation.</p>
    );
  }
  return (
    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
      {items.map((m) => (
        <div
          key={m.id}
          className="aspect-video overflow-hidden rounded-md border border-ink-200 bg-canvas-subtle"
        >
          {m.mime_type.startsWith("image/") && m.url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={m.url} alt={m.caption ?? ""} className="h-full w-full object-cover" />
          ) : null}
        </div>
      ))}
    </div>
  );
}