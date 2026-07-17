"use client";

import * as React from "react";
import Link from "next/link";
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
  Sheet,
  CardDescription,
  CardTitle,
  Field,
} from "@/presentation/primitives";
import { cn } from "@hotel-erp/utils";
import {
  useGroupList,
  useCreateGroup,
  useUpdateGroup,
  useDeleteGroup,
} from "@/features/establishments/hooks";
import type { Group, HotelGroupStatus } from "@hotel-erp/domain-types";

const STATUS_LABEL: Record<HotelGroupStatus, string> = {
  active: "Actif",
  paused: "En pause",
  archived: "Archivé",
};

const STATUS_VARIANT = {
  active: "success",
  paused: "warning",
  archived: "neutral",
} as const;

const STATUSES: HotelGroupStatus[] = ["active", "paused", "archived"];

export function PlatformGroupsPage() {
  const [status, setStatus] = React.useState<HotelGroupStatus | "">("");
  const [search, setSearch] = React.useState("");
  const [openCreate, setOpenCreate] = React.useState(false);

  const { data, isLoading, error } = useGroupList({
    status: status || undefined,
  });
  const del = useDeleteGroup();

  const items = React.useMemo(() => {
    const list = data?.data ?? [];
    if (!search) return list;
    const q = search.toLowerCase();
    return list.filter(
      (g) =>
        g.name.toLowerCase().includes(q) ||
        (g.legal_name ?? "").toLowerCase().includes(q),
    );
  }, [data?.data, search]);

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Catalogue"
        title="Groupes hôteliers"
        description="Le regroupement comptable et juridique au sommet de la hiérarchie multi-tenant. Seul un plateforme admin peut créer ou modifier ces entités (GroupPolicy)."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouveau groupe
          </Button>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <Input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Rechercher par nom ou raison sociale…"
          />
          <Select
            value={status}
            onChange={(e) => setStatus(e.target.value as HotelGroupStatus | "")}
            className="sm:w-56"
          >
            <option value="">Tous les statuts</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {STATUS_LABEL[s]}
              </option>
            ))}
          </Select>
          {(status || search) && (
            <Button
              variant="ghost"
              size="sm"
              leftIcon={<X className="h-3.5 w-3.5" />}
              onClick={() => {
                setStatus("");
                setSearch("");
              }}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> groupe{items.length > 1 ? "s" : ""}
      </p>

      {isLoading && <PageSpinner label="Chargement des groupes…" />}
      {error && (
        <EmptyState title="Erreur de chargement" description={error.message} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          title="Aucun groupe"
          description="Aucun groupe ne correspond. Créez-en un pour démarrer."
        />
      )}

      {!isLoading && !error && items.length > 0 && (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
          {items.map((g) => (
            <GroupCard
              key={g.id}
              group={g}
              onDelete={() => {
                if (confirm(`Supprimer définitivement ${g.name} ?`)) {
                  del.mutate(g.id);
                }
              }}
            />
          ))}
        </div>
      )}

      {openCreate && <CreateGroupSheet onClose={() => setOpenCreate(false)} />}
    </div>
  );
}

function GroupCard({ group, onDelete }: { group: Group; onDelete: () => void }) {
  const variant = STATUS_VARIANT[group.status];
  return (
    <Card variant={variant === "success" ? "gold" : "default"}>
      <CardContent className="p-6">
        <div className="flex items-start justify-between gap-4">
          <div className="min-w-0">
            <CardTitle>{group.name}</CardTitle>
            {group.legal_name && (
              <CardDescription>{group.legal_name}</CardDescription>
            )}
          </div>
          <Badge variant={variant}>{STATUS_LABEL[group.status]}</Badge>
        </div>
        <dl className="mt-5 grid grid-cols-2 gap-3 text-xs">
          <Stat
            label="Enseignes"
            value={group.brands_count ?? 0}
          />
          <Stat
            label="Établissements"
            value={group.establishments_count ?? 0}
          />
          <Stat
            label="Pays"
            value={group.country_code ?? "—"}
          />
          <Stat label="TVA intracom." value={group.tax_id ?? "—"} />
        </dl>
        <div className="mt-5 flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Link
            href={`/establishments?group_id=${group.id}`}
            className="inline-flex h-8 items-center rounded-md px-3 text-xs font-medium tracking-tight text-ink-500 transition-colors hover:bg-ink-100 hover:text-ink-900"
          >
            Établissements
          </Link>
          <Button
            variant="outline"
            size="sm"
            onClick={onDelete}
            isLoading={false}
          >
            Archiver
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

function Stat({ label, value }: { label: string; value: string | number }) {
  return (
    <div>
      <dt className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-400">
        {label}
      </dt>
      <dd className="mt-0.5 font-mono text-sm text-ink-900 tabular-nums">{value}</dd>
    </div>
  );
}

function CreateGroupSheet({ onClose }: { onClose: () => void }) {
  const create = useCreateGroup();
  const [name, setName] = React.useState("");
  const [legalName, setLegalName] = React.useState("");
  const [taxId, setTaxId] = React.useState("");
  const [country, setCountry] = React.useState("");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!name.trim()) local.name = "Nom requis.";
    else if (name.length > 128) local.name = "Maximum 128 caractères.";
    if (country && country.length !== 2) local.country = "Code ISO 2 lettres (ex. FR).";
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    create.mutate(
      {
        name: name.trim(),
        legal_name: legalName.trim() || null,
        tax_id: taxId.trim() || null,
        country_code: country.trim().toUpperCase() || null,
      },
      {
        onSuccess: () => {
          setName("");
          setLegalName("");
          setTaxId("");
          setCountry("");
          onClose();
        },
      },
    );
  };

  return (
    <Sheet
      open
      onClose={onClose}
      title="Nouveau groupe hôtelier"
      description="Action réservée aux plateforme admins (GroupPolicy)."
    >
      <form onSubmit={submit} className="flex flex-col gap-5 px-6 pb-8 pt-6">
        <Field label="Nom commercial" required error={errors.name}>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Maison Hôtels & Resorts"
            invalid={!!errors.name}
            maxLength={128}
          />
        </Field>
        <Field label="Raison sociale" optional error={errors.legal_name}>
          <Input
            value={legalName}
            onChange={(e) => setLegalName(e.target.value)}
            placeholder="Maison Hôtels & Resorts SAS"
            maxLength={128}
          />
        </Field>
        <Field label="TVA intracommunautaire" optional>
          <Input
            value={taxId}
            onChange={(e) => setTaxId(e.target.value)}
            placeholder="FR12345678901"
            maxLength={64}
          />
        </Field>
        <Field
          label="Code pays (ISO 3166-1 alpha-2)"
          optional
          error={errors.country}
          hint="2 lettres majuscules (ex. FR, BE, CH)."
        >
          <Input
            value={country}
            onChange={(e) => setCountry(e.target.value.toUpperCase())}
            placeholder="FR"
            maxLength={2}
            invalid={!!errors.country}
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={create.isPending}>
            Créer le groupe
          </Button>
        </div>
      </form>
    </Sheet>
  );
}
