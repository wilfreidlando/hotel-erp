"use client";

import * as React from "react";
import { Plus, X } from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  Badge,
  Modal,
  Field,
  CardDescription,
  CardTitle,
} from "@/presentation/primitives";
import {
  useBrandList,
  useGroupList,
  useCreateBrand,
  useDeleteBrand,
} from "@/features/establishments/hooks";
import type { Brand, Group } from "@hotel-erp/domain-types";

export function PlatformBrandsPage() {
  const [groupId, setGroupId] = React.useState<string>("");
  const [search, setSearch] = React.useState("");
  const [openCreate, setOpenCreate] = React.useState(false);

  const { data, isLoading, error } = useBrandList({
    group_id: groupId || undefined,
  });
  const { data: groups } = useGroupList();
  const del = useDeleteBrand();

  const items = React.useMemo(() => {
    const list = data?.data ?? [];
    if (!search) return list;
    const q = search.toLowerCase();
    return list.filter(
      (b) =>
        b.name.toLowerCase().includes(q) ||
        (b.code ?? "").toLowerCase().includes(q),
    );
  }, [data?.data, search]);

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Catalogue"
        title="Enseignes commerciales"
        description="Identité commerciale (charter de marque) rattachée à un groupe. La création/modification est réservée aux plateforme admins (BrandPolicy)."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouvelle enseigne
          </Button>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <Input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Rechercher par nom ou code…"
          />
          <Select
            value={groupId}
            onChange={(e) => setGroupId(e.target.value)}
            className="sm:w-72"
          >
            <option value="">Tous les groupes</option>
            {(groups?.data ?? []).map((g) => (
              <option key={g.id} value={g.id}>
                {g.name}
              </option>
            ))}
          </Select>
          {(groupId || search) && (
            <Button
              variant="ghost"
              size="sm"
              leftIcon={<X className="h-3.5 w-3.5" />}
              onClick={() => {
                setGroupId("");
                setSearch("");
              }}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> enseigne{items.length > 1 ? "s" : ""}
      </p>

      {isLoading && <PageSpinner label="Chargement des enseignes…" />}
      {error && (
        <EmptyState title="Erreur de chargement" description={error.message} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          title="Aucune enseigne"
          description="Aucun résultat. Créez-en une pour commencer."
        />
      )}

      {!isLoading && !error && items.length > 0 && (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
          {items.map((b) => (
            <BrandCard
              key={b.id}
              brand={b}
              onDelete={() => {
                if (confirm(`Supprimer définitivement ${b.name} ?`)) {
                  del.mutate(b.id);
                }
              }}
            />
          ))}
        </div>
      )}

      {openCreate && (
        <CreateBrandSheet
          groups={groups?.data ?? []}
          defaultGroupId={groupId || undefined}
          onClose={() => setOpenCreate(false)}
        />
      )}
    </div>
  );
}

function BrandCard({ brand, onDelete }: { brand: Brand; onDelete: () => void }) {
  const tone = brand.is_active
    ? brand.charter?.primary_color ?? "#C9A65A"
    : "#A1A1A1";
  return (
    <Card>
      <div
        className="h-1.5"
        style={{ backgroundColor: tone }}
        aria-hidden
      />
      <CardContent className="p-6">
        <div className="flex items-start justify-between gap-4">
          <div>
            <CardTitle>{brand.name}</CardTitle>
            {brand.code && (
              <p className="mt-1 font-mono text-xs uppercase tracking-wider text-ink-500">
                {brand.code}
              </p>
            )}
            {brand.description && (
              <CardDescription className="mt-2 line-clamp-2">
                {brand.description}
              </CardDescription>
            )}
          </div>
          <Badge variant={brand.is_active ? "success" : "muted"}>
            {brand.is_active ? "Active" : "Inactive"}
          </Badge>
        </div>
        <p className="mt-5 text-xs text-ink-500">
          {brand.establishment_count ?? 0} établissement{(brand.establishment_count ?? 0) > 1 ? "s" : ""}
        </p>
        <div className="mt-4 flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button
            variant="outline"
            size="sm"
            onClick={onDelete}
            disabled={!brand.is_active}
          >
            Archiver
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

function CreateBrandSheet({
  groups,
  defaultGroupId,
  onClose,
}: {
  groups: Group[];
  defaultGroupId?: string;
  onClose: () => void;
}) {
  const create = useCreateBrand();
  const [groupId, setGroupId] = React.useState(defaultGroupId ?? "");
  const [name, setName] = React.useState("");
  const [code, setCode] = React.useState("");
  const [description, setDescription] = React.useState("");
  const [logoUrl, setLogoUrl] = React.useState("");
  const [primaryColor, setPrimaryColor] = React.useState("");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!groupId) local.group_id = "Sélectionnez un groupe.";
    if (!name.trim()) local.name = "Nom requis.";
    else if (name.length > 128) local.name = "Maximum 128 caractères.";
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    const charter =
      logoUrl || primaryColor
        ? {
            logo_url: logoUrl.trim() || null,
            primary_color: primaryColor.trim() || null,
          }
        : null;
    create.mutate(
      {
        group_id: groupId,
        name: name.trim(),
        code: code.trim().toUpperCase() || null,
        description: description.trim() || null,
        charter,
      },
      {
        onSuccess: () => {
          setName("");
          setCode("");
          setDescription("");
          setLogoUrl("");
          setPrimaryColor("");
          onClose();
        },
      },
    );
  };

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title="Nouvelle enseigne"
      description="L'enseigne appartient à exactement un groupe (relation 1-1 obligatoire côté backend)."
    >
      <form onSubmit={submit} className="flex flex-col gap-5 px-6 pb-8 pt-6">
        <Field label="Groupe" required error={errors.group_id}>
          <Select
            value={groupId}
            onChange={(e) => setGroupId(e.target.value)}
            invalid={!!errors.group_id}
          >
            <option value="">— Sélectionner —</option>
            {groups.map((g) => (
              <option key={g.id} value={g.id}>
                {g.name}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Nom de l'enseigne" required error={errors.name}>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Belle Époque"
            invalid={!!errors.name}
            maxLength={128}
          />
        </Field>
        <Field
          label="Code interne"
          optional
          hint="Ex. BE_OS — alpha_dash, max 32 caractères."
        >
          <Input
            value={code}
            onChange={(e) => setCode(e.target.value.toUpperCase())}
            placeholder="BE_EPOQUE"
            maxLength={32}
          />
        </Field>
        <Field label="Description" optional>
          <textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={3}
            maxLength={2000}
            className="w-full rounded-md bg-canvas border border-ink-200 text-sm px-3.5 py-2.5 text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:ring-offset-2 focus:ring-offset-canvas"
            placeholder="Univers de marque, positionnement…"
          />
        </Field>
        <Field label="Logo (URL)" optional>
          <Input
            value={logoUrl}
            onChange={(e) => setLogoUrl(e.target.value)}
            placeholder="https://cdn.example.com/logo.svg"
            maxLength={512}
            type="url"
          />
        </Field>
        <Field
          label="Couleur primaire"
          optional
          hint="Code hex court (#RGB) ou long (#RRGGBB)."
        >
          <Input
            value={primaryColor}
            onChange={(e) => setPrimaryColor(e.target.value)}
            placeholder="#C9A65A"
            maxLength={9}
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={create.isPending}>
            Créer l'enseigne
          </Button>
        </div>
      </form>
    </Modal>
  );
}
