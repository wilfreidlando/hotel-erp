"use client";

import * as React from "react";
import { Plus, Trash2, Pencil, X, Image as ImageIcon } from "lucide-react";
import { MediaGallery } from "@/features/media/presentation";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Textarea,
  Card,
  CardContent,
  CardTitle,
  CardDescription,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { CATEGORY_STATUS_LABELS } from "@/presentation/status/status-labels";
import { friendlyApiMessage, useApiError } from "@/presentation/use-api-error";
import type {
  CreateRoomCategoryInput,
  PaginatedResult,
  RoomCategory,
  RoomCategoryEquipment,
  UpdateRoomCategoryInput,
  UUID,
} from "@hotel-erp/domain-types";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";

/**
 * Module 3 — Room categories page.
 *
 * Covers the commercial category CRUD on `/room-categories`. Sub-
 * resources (equipment + photos) get their own Sheet-driven editors
 * because the Form Request payloads diverge.
 *
 * Backend: `RoomCategoryController` (routes/api.php lines 196-214)
 * with sub-controllers `RoomCategoryEquipmentController` and
 * `RoomCategoryPhotoController`.
 */

const CATEGORY_STATUSES = ["active", "inactive", "draft"] as const;

export function RoomCategoriesListPage() {
  const [status, setStatus] = React.useState<string>("");
  const [openCreate, setOpenCreate] = React.useState(false);
  const [editing, setEditing] = React.useState<RoomCategory | null>(null);
  const [equipmentFor, setEquipmentFor] = React.useState<RoomCategory | null>(
    null,
  );
  const [photosFor, setPhotosFor] = React.useState<RoomCategory | null>(null);

  const qc = useQueryClient();
  const { session } = useSessionContext();
  const toast = useToast();
  const { showError } = useApiError();
  const [deletingId, setDeletingId] = React.useState<UUID | null>(null);

  const { data, isLoading, error } = useQuery<PaginatedResult<RoomCategory>>({
    queryKey: ["room-categories", "list", status],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.roomCategories.list({
        status: (status || undefined) as
          | "active"
          | "inactive"
          | "draft"
          | undefined,
      });
    },
    enabled: !!session,
  });

  const deleteMut = useMutation<unknown, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      return client.roomCategories.delete(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["room-categories"] });
      toast.success("Catégorie supprimée.");
    },
    onError: (err) => showError(err, "la suppression de la catégorie"),
  });

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 3"
        title="Catégories de chambre"
        description="Type commercial d'une chambre (Standard, Deluxe, Suite). Définit la capacité, le tarif de base et les équipements/photos."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouvelle catégorie
          </Button>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <Select
            value={status}
          onChange={(e) =>
            setStatus(e.target.value as "active" | "inactive" | "draft" | "")
          }
          className="sm:w-56"
        >
          <option value="">Tous les statuts</option>
            {CATEGORY_STATUSES.map((s) => (
              <option key={s} value={s}>
                {CATEGORY_STATUS_LABELS[s]}
              </option>
            ))}
          </Select>
          {status && (
            <Button
              variant="ghost"
              size="sm"
              leftIcon={<X className="h-3.5 w-3.5" />}
              onClick={() => setStatus("")}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> catégorie{items.length > 1 ? "s" : ""}
      </p>

      {isLoading && <PageSpinner label="Chargement des catégories…" />}
      {error && (
        <PageError
          kind="load"
          description={friendlyApiMessage(error, "le chargement des catégories")}
        />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          title="Aucune catégorie"
          description="Créez votre première catégorie pour typer vos chambres."
          action={
            <Button leftIcon={<Plus className="h-4 w-4" />} onClick={() => setOpenCreate(true)}>
              Créer une catégorie
            </Button>
          }
        />
      )}

      {!isLoading && items.length > 0 && (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
          {items.map((c) => (
            <CategoryCard
              key={c.id}
              category={c}
              onEdit={() => setEditing(c)}
              onEquipment={() => setEquipmentFor(c)}
              onPhotos={() => setPhotosFor(c)}
              onDelete={() => setDeletingId(c.id)}
            />
          ))}
        </div>
      )}

      <ConfirmDialog
        open={!!deletingId}
        title="Supprimer cette catégorie ?"
        description={`« ${items.find((c) => c.id === deletingId)?.name ?? ""} » sera retirée de la vente. Les chambres existantes ne sont pas modifiées.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={deleteMut.isPending}
        onConfirm={() => {
          if (deletingId) deleteMut.mutate(deletingId);
          setDeletingId(null);
        }}
        onClose={() => setDeletingId(null)}
      />

      {openCreate && (
        <CategorySheet onClose={() => setOpenCreate(false)} />
      )}
      {editing && (
        <CategorySheet
          initial={editing}
          onClose={() => setEditing(null)}
        />
      )}
      {equipmentFor && (
        <EquipmentSheet
          category={equipmentFor}
          onClose={() => setEquipmentFor(null)}
        />
      )}
      {photosFor && (
        <PhotosSheet
          category={photosFor}
          onClose={() => setPhotosFor(null)}
        />
      )}
    </div>
  );
}

function CategoryCard({
  category,
  onEdit,
  onEquipment,
  onPhotos,
  onDelete,
}: {
  category: RoomCategory;
  onEdit: () => void;
  onEquipment: () => void;
  onPhotos: () => void;
  onDelete: () => void;
}) {
  const variant =
    category.status === "active"
      ? "success"
      : category.status === "draft"
        ? "muted"
        : "neutral";
  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-start justify-between gap-3">
          <div>
            <CardTitle>{category.name}</CardTitle>
            <CardDescription>
              Code <span className="font-mono">{category.code}</span> ·
              {" "}jusqu'à {category.max_occupancy} pers.
            </CardDescription>
          </div>
          <Badge variant={variant}>
            {CATEGORY_STATUS_LABELS[category.status as keyof typeof CATEGORY_STATUS_LABELS] ??
              category.status}
          </Badge>
        </div>
        <dl className="mt-5 grid grid-cols-2 gap-3 text-xs">
          <Meta label="Tarif base" value={category.base_rate} />
          <Meta label="Devise" value={category.currency} />
          <Meta label="Chambres" value={`${category.available_rooms}/${category.total_rooms}`} />
          <Meta label="Vue" value={category.default_view} />
        </dl>
        <div className="mt-5 flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button variant="ghost" size="sm" onClick={onEquipment}>
            Équipements
          </Button>
          <Button variant="ghost" size="sm" leftIcon={<ImageIcon className="h-3 w-3" />} onClick={onPhotos}>
            Photos
          </Button>
          <Button variant="outline" size="sm" leftIcon={<Pencil className="h-3 w-3" />} onClick={onEdit}>
            Modifier
          </Button>
          <Button variant="ghost" size="sm" leftIcon={<Trash2 className="h-3 w-3" />} onClick={onDelete}>
            Supprimer
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

function Meta({ label, value }: { label: string; value: string | number }) {
  return (
    <div>
      <dt className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-400">
        {label}
      </dt>
      <dd className="mt-0.5 font-mono text-sm text-ink-900 tabular-nums">
        {value}
      </dd>
    </div>
  );
}

function CategorySheet({
  initial,
  onClose,
}: {
  initial?: RoomCategory;
  onClose: () => void;
}) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const { showError } = useApiError();
  const fx = useCurrencyConversion();

  const createMut = useMutation<RoomCategory, ApiError, CreateRoomCategoryInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.roomCategories.create(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["room-categories"] });
      toast.success("Catégorie créée.");
      onClose();
    },
    onError: (err) => showError(err, "la création de la catégorie"),
  });
  const updateMut = useMutation<
    RoomCategory,
    ApiError,
    { id: UUID; input: UpdateRoomCategoryInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.roomCategories.update(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["room-categories"] });
      toast.success("Catégorie mise à jour.");
      onClose();
    },
    onError: (err) => showError(err, "la mise à jour de la catégorie"),
  });

  const [code, setCode] = React.useState(initial?.code ?? "");
  const [name, setName] = React.useState(initial?.name ?? "");
  const [description, setDescription] = React.useState(
    initial?.description ?? "",
  );
  const [maxOccupancy, setMaxOccupancy] = React.useState<string>(
    initial ? String(initial.max_occupancy) : "2",
  );
  const [maxAdults, setMaxAdults] = React.useState<string>(
    initial ? String(initial.max_adults) : "2",
  );
  const [maxChildren, setMaxChildren] = React.useState<string>(
    initial ? String(initial.max_children) : "0",
  );
  const [baseRate, setBaseRate] = React.useState<string>(
    initial?.base_rate ?? "",
  );
  const [currency, setCurrency] = React.useState(initial?.currency ?? fx.base);
  const [status, setStatus] = React.useState<string>(
    initial?.status ?? "active",
  );

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const base = {
      establishment_id: initial?.establishment_id ?? "",
      code: code.trim(),
      name: name.trim(),
      description: description.trim() || null,
      max_occupancy: Number(maxOccupancy),
      max_adults: Number(maxAdults),
      max_children: Number(maxChildren),
      base_rate: Number(baseRate),
      currency: currency.trim().toUpperCase(),
    };
    if (initial) {
      updateMut.mutate({
        id: initial.id,
        input: { ...base, status: status as "active" | "inactive" | "draft" },
      });
    } else {
      createMut.mutate({
        ...base,
        status: status as "active" | "inactive" | "draft",
      });
    }
  };

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={initial ? `Modifier ${initial.name}` : "Nouvelle catégorie"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Code" required>
            <Input
              value={code}
              onChange={(e) => setCode(e.target.value.toUpperCase())}
              placeholder="STD"
              disabled={!!initial}
            />
          </Field>
          <Field label="Nom commercial" required>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Chambre Standard"
            />
          </Field>
        </div>
        <Field label="Description" optional>
          <Textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={2}
          />
        </Field>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Pers. max">
            <Input
              type="number"
              min={1}
              value={maxOccupancy}
              onChange={(e) => setMaxOccupancy(e.target.value)}
            />
          </Field>
          <Field label="Adultes max">
            <Input
              type="number"
              min={1}
              value={maxAdults}
              onChange={(e) => setMaxAdults(e.target.value)}
            />
          </Field>
          <Field label="Enfants max">
            <Input
              type="number"
              min={0}
              value={maxChildren}
              onChange={(e) => setMaxChildren(e.target.value)}
            />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Tarif de base" required>
            <Input
              type="number"
              step="0.01"
              value={baseRate}
              onChange={(e) => setBaseRate(e.target.value)}
            />
          </Field>
          <Field label="Devise" required>
            <Input
              value={currency}
              onChange={(e) => setCurrency(e.target.value.toUpperCase())}
              maxLength={3}
            />
          </Field>
        </div>
        <Field label="Statut">
          <Select value={status} onChange={(e) => setStatus(e.target.value)}>
            {CATEGORY_STATUSES.map((s) => (
              <option key={s} value={s}>
                {CATEGORY_STATUS_LABELS[s]}
              </option>
            ))}
          </Select>
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            isLoading={createMut.isPending || updateMut.isPending}
          >
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function EquipmentSheet({
  category,
  onClose,
}: {
  category: RoomCategory;
  onClose: () => void;
}) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const { showError } = useApiError();

  const { data, isLoading } = useQuery<RoomCategoryEquipment[]>({
    queryKey: ["room-categories", "equipment", category.id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.roomCategories.listEquipment(category.id);
      return (res.data as unknown as RoomCategoryEquipment[]) ?? [];
    },
    enabled: !!session,
  });

  const syncMut = useMutation<unknown, ApiError, Array<{ name: string; quantity: number }>>({
    mutationFn: async (equipment) => {
      const client = createApiClient({ session });
      return client.roomCategories.syncEquipment(category.id, { equipment });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["room-categories"] });
      qc.invalidateQueries({ queryKey: ["room-categories", "equipment"] });
      toast.success("Équipements synchronisés.");
    },
    onError: (err) => showError(err, "la synchronisation des équipements"),
  });

  const [items, setItems] = React.useState<Array<{ name: string; quantity: number }>>(
    [],
  );

  React.useEffect(() => {
    if (!isLoading && data) {
      setItems(
        data.map((e) => ({ name: e.name, quantity: e.quantity })),
      );
    }
  }, [data, isLoading]);

  const addRow = () => setItems((prev) => [...prev, { name: "", quantity: 1 }]);
  const removeRow = (i: number) =>
    setItems((prev) => prev.filter((_, idx) => idx !== i));

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={`Équipements — ${category.name}`}
      description="L'enregistrement remplace l'inventaire complet."
    >
      <div className="flex flex-col gap-4 px-6 pb-8 pt-6">
        {items.length === 0 && (
          <p className="text-sm italic text-ink-400">
            Aucun équipement. Cliquez sur « Ajouter » pour commencer.
          </p>
        )}
        {items.map((row, idx) => (
          <div key={idx} className="grid grid-cols-12 gap-2">
            <Input
              className="col-span-8"
              value={row.name}
              onChange={(e) =>
                setItems((prev) =>
                  prev.map((r, i) =>
                    i === idx ? { ...r, name: e.target.value } : r,
                  ),
                )
              }
              placeholder="Nom (TV, Minibar, Climatisation…)"
            />
            <Input
              className="col-span-3"
              type="number"
              min={1}
              value={row.quantity}
              onChange={(e) =>
                setItems((prev) =>
                  prev.map((r, i) =>
                    i === idx ? { ...r, quantity: Number(e.target.value) } : r,
                  ),
                )
              }
            />
            <Button
              type="button"
              variant="ghost"
              size="sm"
              leftIcon={<Trash2 className="h-3 w-3" />}
              className="col-span-1"
              onClick={() => removeRow(idx)}
            >
              {/* icon only */}
            </Button>
          </div>
        ))}
        <Button
          type="button"
          variant="outline"
          leftIcon={<Plus className="h-3.5 w-3.5" />}
          onClick={addRow}
        >
          Ajouter un équipement
        </Button>
        <div className="mt-2 flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Fermer
          </Button>
          <Button
            type="button"
            variant="primary"
            isLoading={syncMut.isPending}
            onClick={() => syncMut.mutate(items.filter((i) => i.name.trim()))}
          >
            Synchroniser
          </Button>
        </div>
      </div>
    </Modal>
  );
}

function PhotosSheet({
  category,
  onClose,
}: {
  category: RoomCategory;
  onClose: () => void;
}) {
  // Phase 1 — Le CRUD legacy `room_category_photos` est supprimé.
  // Les photos vivent dans `media_attachments` (polymorphe), consommées
  // par `<MediaGallery>` qui sait gérer upload / réordonnancement /
  // suppression / anonymisation / primary, le tout gated par RBAC.
  const subjectType = "App\\Domain\\RoomCategory\\Models\\RoomCategory";

  return (
    <Modal size="lg" open onClose={onClose} title={`Photos — ${category.name}`}>
      <div className="px-6 pb-8 pt-6">
        <MediaGallery
          subjectType={subjectType}
          subjectId={category.id}
          kind="photo"
        />
      </div>
    </Modal>
  );
}
