"use client";

import * as React from "react";
import Link from "next/link";
import {
  Building2,
  ChevronRight,
  LogIn,
  LogOut,
  Plus,
  Ban,
  RefreshCw,
  Palette,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Button,
  Card,
  CardContent,
  EmptyState,
  PageSpinner,
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetDescription,
  SheetFooter,
  Input,
  Textarea,
  Field,
  Badge,
} from "@/presentation/primitives";
import { useNetworkStatus } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { useGroupBrandList } from "@/features/group-brands/use-group-brands";
import {
  useCreateGroupBrand,
  useUpdateGroupBrand,
  useDeleteGroupBrand,
} from "@/features/group-brands/use-mutations";
import { useT } from "@/i18n/i18n";
import type { GroupBrand } from "@hotel-erp/domain-types";

/**
 * `/group/brands` — gestion des marques (D-006) du portail groupe.
 *
 * Surface `(group)` — distincte des portails éditeur et établissement.
 *
 * ## Direction visuelle (D-041 + charte skill)
 * - **Palette neutre stricte** — uniquement `ink-*` + `canvas*`. Aucune
 *   teinte or / ruby / emerald. Cohérent avec `group/dashboard`.
 * - **Héros éditorial sobre** — chiffre d'inventaire en IBM Plex Mono
 *   très grand, kicker en small-caps. Le ton est « répertoire
 *   graphique » plutôt que « page marketing ».
 * - **Signature** — la **pastille bicolore** générée à partir de la
 *   charte de la marque (couleurs `primary_color` /
 *   `secondary_color`). Quand la charte est vide, on retombe sur la
 *   palette neutre (ink-100 / ink-300). Distinctive du coup d'œil
 *   « book de marques ».
 * - **Six états obligatoires** — chargement, vide motivé, erreur avec
 *   retry, hors-ligne, droit refusé (403), données périmées (spinner
 *   sur le bouton Actualiser).
 * - **Aucune règle métier** — CRUD pur, pas de validation côté
 *   client, le backend répond 422 et le message est propagé en toast.
 */
export function BrandsPage() {
  const t = useT();
  const { session, hydrated } = useSessionContext();
  const network = useNetworkStatus();
  const { data, isLoading, error, refetch, isFetching } = useGroupBrandList();
  const deleteMutation = useDeleteGroupBrand();
  const [editing, setEditing] = React.useState<GroupBrand | null>(null);
  const [creating, setCreating] = React.useState(false);

  if (!hydrated) {
    return <PageSpinner label={t("group.brands.loading")} />;
  }

  if (!session || !session.groupId) {
    return (
      <Notice
        kind="denied"
        title={t("group.brands.denied.title")}
        description={t("group.brands.denied.description")}
      />
    );
  }

  if (!network.online) {
    return (
      <Notice
        kind="offline"
        title={t("group.brands.offline.title")}
        description={t("group.brands.offline.description")}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
            leftIcon={
              <RefreshCw className={cn("h-3.5 w-3.5", isFetching && "animate-spin")} />
            }
          >
            {t("common.refresh")}
          </Button>
        }
      />
    );
  }

  if (isLoading || !data) {
    return <PageSpinner label={t("group.brands.loading")} />;
  }

  if (error) {
    const denied = "status" in error && (error as { status?: number }).status === 403;
    if (denied) {
      return (
        <Notice
          kind="denied"
          title={t("group.brands.denied.title")}
          description={t("group.brands.denied.description")}
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.brands.error.title")}
        description={t("group.brands.error.description")}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
          >
            {t("group.brands.error.retry")}
          </Button>
        }
      />
    );
  }

  const brands = data;
  const isStale = isFetching;
  const total = brands.length;
  const activeCount = brands.filter((b) => b.status === "active").length;

  return (
    <div className="space-y-10">
      <Header
        total={total}
        activeCount={activeCount}
        isStale={isStale}
        onRefresh={() => void refetch()}
        onCreate={() => setCreating(true)}
      />

      {brands.length === 0 ? (
        <EmptyState
          icon={<Palette className="h-6 w-6" />}
          title={t("group.brands.empty.title")}
          description={t("group.brands.empty.description")}
          action={
            <Button
              onClick={() => setCreating(true)}
              leftIcon={<Plus className="h-4 w-4" />}
            >
              {t("group.brands.empty.action")}
            </Button>
          }
        />
      ) : (
        <Card>
          <CardContent className="px-0 py-0">
            <header className="flex items-end justify-between gap-6 border-b border-ink-100 px-6 pb-4 pt-6">
              <div>
                <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
                  {t("group.brands.list.title")}
                </h2>
                <p className="mt-1 text-xs text-ink-500">
                  {t("group.brands.list.subtitle")}
                </p>
              </div>
              <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-400">
                {total}
              </span>
            </header>
            <ul className="divide-y divide-ink-100">
              {brands.map((brand) => (
                <BrandRow
                  key={brand.id}
                  brand={brand}
                  onEdit={() => setEditing(brand)}
                  onDelete={() => {
                    deleteMutation.mutate(brand.id);
                  }}
                  isDeleting={deleteMutation.isPending && deleteMutation.variables === brand.id}
                />
              ))}
            </ul>
          </CardContent>
        </Card>
      )}

      <BrandSheet
        open={creating}
        onClose={() => setCreating(false)}
        onSaved={() => setCreating(false)}
        title={t("group.brands.create.title")}
        description={t("group.brands.create.description")}
        submitLabel={t("common.create")}
      />

      <BrandSheet
        open={!!editing}
        onClose={() => setEditing(null)}
        onSaved={() => setEditing(null)}
        brand={editing ?? undefined}
        title={t("group.brands.edit.title")}
        description={t("group.brands.edit.description")}
        submitLabel={t("common.save")}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// En-tête — la thèse du répertoire.
// ---------------------------------------------------------------------------

function Header({
  total,
  activeCount,
  isStale,
  onRefresh,
  onCreate,
}: {
  total: number;
  activeCount: number;
  isStale: boolean;
  onRefresh: () => void;
  onCreate: () => void;
}) {
  const t = useT();
  return (
    <section className="border-b border-ink-100 pb-10">
      <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
        <div className="min-w-0">
          <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
            {t("group.brands.kicker")}
          </p>
          <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
            {t("group.brands.title")}
          </h1>
          <p className="mt-2 text-sm text-ink-500">
            {t("group.brands.subtitle")}
          </p>
        </div>

        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={onRefresh}
            aria-label={t("common.refresh")}
            className={cn(
              "inline-flex items-center gap-2 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors",
              "hover:border-ink-300 hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            <RefreshCw className={cn("h-3.5 w-3.5", isStale && "animate-spin")} />
            {t("common.refresh")}
          </button>
          <Button onClick={onCreate} leftIcon={<Plus className="h-4 w-4" />}>
            {t("group.brands.create.title")}
          </Button>
        </div>
      </div>

      <dl className="mt-10 grid grid-cols-2 gap-x-12 gap-y-3 sm:grid-cols-3">
        <div>
          <dt className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500">
            {t("group.brands.stats.total")}
          </dt>
          <dd className="mt-1 font-display text-3xl tabular-nums text-ink-900">
            {total}
          </dd>
        </div>
        <div>
          <dt className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500">
            {t("group.brands.stats.active")}
          </dt>
          <dd className="mt-1 font-display text-3xl tabular-nums text-ink-900">
            {activeCount}
          </dd>
        </div>
      </dl>
    </section>
  );
}

// ---------------------------------------------------------------------------
// Carte importée — Card / CardContent pour respecter la convention du
// tableau de bord groupe.
// ---------------------------------------------------------------------------

import { Card, CardContent } from "@/presentation/primitives";

// ---------------------------------------------------------------------------
// Ligne du répertoire — pastille bicolore + nom + meta.
// ---------------------------------------------------------------------------

function BrandRow({
  brand,
  onEdit,
  onDelete,
  isDeleting,
}: {
  brand: GroupBrand;
  onEdit: () => void;
  onDelete: () => void;
  isDeleting: boolean;
}) {
  const t = useT();
  const charter = brand.charter;
  const primary = charter?.primary_color ?? null;
  const secondary = charter?.secondary_color ?? null;
  const count = brand.establishment_count ?? 0;
  const status = brand.status;
  return (
    <li className="group">
      <div className="flex items-center gap-5 px-6 py-4 transition-colors hover:bg-canvas-subtle/40">
        <BrandSwatch primary={primary} secondary={secondary} />
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <p className="truncate font-medium text-ink-900">{brand.name}</p>
            <StatusBadge status={status} />
          </div>
          {brand.description ? (
            <p className="mt-0.5 truncate text-sm text-ink-500">{brand.description}</p>
          ) : (
            <p className="mt-0.5 font-mono text-[10px] uppercase tracking-[0.15em] text-ink-400">
              {t("group.brands.list.noDescription")}
            </p>
          )}
        </div>
        <div className="hidden text-right sm:block">
          <p className="font-display text-base tabular-nums text-ink-900">{count}</p>
          <p className="font-mono text-[10px] uppercase tracking-[0.15em] text-ink-500">
            {t("group.brands.list.establishments", { count })}
          </p>
        </div>
        <div className="flex shrink-0 items-center gap-2">
          <Link
            href={`/group/brands/${brand.id}`}
            className={cn(
              "inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-ink-600 transition-colors",
              "hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            {t("group.brands.list.open")}
            <ChevronRight className="h-3.5 w-3.5" />
          </Link>
          <button
            type="button"
            onClick={onEdit}
            className="rounded-md px-2 py-1 text-xs font-medium text-ink-600 hover:bg-canvas-subtle hover:text-ink-900"
          >
            {t("common.edit")}
          </button>
          <button
            type="button"
            onClick={onDelete}
            disabled={isDeleting}
            className="rounded-md px-2 py-1 text-xs font-medium text-ink-600 hover:bg-canvas-subtle hover:text-ink-900 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {t("common.delete")}
          </button>
        </div>
      </div>
    </li>
  );
}

// ---------------------------------------------------------------------------
// Pastille bicolore — la signature visuelle de l'écran.
// ---------------------------------------------------------------------------

function BrandSwatch({
  primary,
  secondary,
}: {
  primary: string | null;
  secondary: string | null;
}) {
  const a = primary ?? undefined;
  const b = secondary ?? undefined;
  // Si la charte est renseignée, on l'utilise. Sinon on retombe sur
  // deux densités d'encre neutres — le ton du produit reste intact.
  const useCharter = !!a && !!b;
  return (
    <div
      aria-hidden
      className="flex h-10 w-10 shrink-0 overflow-hidden rounded-md ring-1 ring-ink-200"
    >
      <div
        className="h-full w-1/2"
        style={useCharter ? { backgroundColor: a } : undefined}
      />
      <div
        className={cn(
          "h-full w-1/2",
          useCharter ? "" : "bg-ink-300",
        )}
        style={useCharter ? { backgroundColor: b } : undefined}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// Statut — pastille sémantique minimale (D-041 — pas d'accent saturé).
// ---------------------------------------------------------------------------

function StatusBadge({ status }: { status: GroupBrand["status"] }) {
  const t = useT();
  if (status === "active") {
    return (
      <Badge variant="neutral" size="sm">
        {t("group.brands.status.active")}
      </Badge>
    );
  }
  if (status === "paused") {
    return (
      <Badge variant="warning" size="sm">
        {t("group.brands.status.paused")}
      </Badge>
    );
  }
  return (
    <Badge variant="muted" size="sm">
      {t("group.brands.status.archived")}
    </Badge>
  );
}

// ---------------------------------------------------------------------------
// Drawer de création / édition.
// ---------------------------------------------------------------------------

function BrandSheet({
  open,
  onClose,
  onSaved,
  brand,
  title,
  description,
  submitLabel,
}: {
  open: boolean;
  onClose: () => void;
  onSaved: () => void;
  brand?: GroupBrand;
  title: string;
  description: string;
  submitLabel: string;
}) {
  const t = useT();
  const createMutation = useCreateGroupBrand();
  const updateMutation = useUpdateGroupBrand();
  const isEdit = !!brand;
  const mutation = isEdit ? updateMutation : createMutation;
  const isPending = mutation.isPending;

  const [name, setName] = React.useState("");
  const [desc, setDesc] = React.useState("");
  const [primary, setPrimary] = React.useState("");
  const [secondary, setSecondary] = React.useState("");
  const [typography, setTypography] = React.useState("");

  React.useEffect(() => {
    if (!open) return;
    if (brand) {
      setName(brand.name);
      setDesc(brand.description ?? "");
      setPrimary(brand.charter?.primary_color ?? "");
      setSecondary(brand.charter?.secondary_color ?? "");
      setTypography(brand.charter?.typography ?? "");
    } else {
      setName("");
      setDesc("");
      setPrimary("");
      setSecondary("");
      setTypography("");
    }
  }, [open, brand]);

  const submit = async () => {
    if (!name.trim()) return;
    const charter =
      primary || secondary || typography
        ? {
            primary_color: primary || null,
            secondary_color: secondary || null,
            typography: typography || null,
          }
        : null;
    if (isEdit && brand) {
      await updateMutation.mutateAsync({
        id: brand.id,
        input: {
          name: name.trim(),
          description: desc.trim() || null,
          charter,
        },
      });
    } else {
      await createMutation.mutateAsync({
        name: name.trim(),
        description: desc.trim() || null,
        charter,
      });
    }
    onSaved();
  };

  return (
    <Sheet open={open} onClose={onClose} title={title} description={description}>
      <SheetContent>
        <SheetHeader className="px-6">
          <SheetTitle>{title}</SheetTitle>
          <SheetDescription>{description}</SheetDescription>
        </SheetHeader>
        <div className="space-y-5 px-6 py-6">
          <Field label={t("group.brands.form.name")} htmlFor="brand-name" required>
            <Input
              id="brand-name"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t("group.brands.form.namePlaceholder")}
              autoFocus
            />
          </Field>
          <Field
            label={t("group.brands.form.description")}
            htmlFor="brand-desc"
            optional
          >
            <Textarea
              id="brand-desc"
              value={desc}
              onChange={(e) => setDesc(e.target.value)}
              placeholder={t("group.brands.form.descriptionPlaceholder")}
              rows={3}
            />
          </Field>

          <div className="border-t border-ink-100 pt-5">
            <p className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500">
              {t("group.brands.form.charter")}
            </p>
            <div className="mt-4 grid grid-cols-2 gap-4">
              <Field
                label={t("group.brands.form.primary")}
                htmlFor="brand-primary"
                optional
              >
                <Input
                  id="brand-primary"
                  type="text"
                  value={primary}
                  onChange={(e) => setPrimary(e.target.value)}
                  placeholder="#111111"
                  maxLength={7}
                />
              </Field>
              <Field
                label={t("group.brands.form.secondary")}
                htmlFor="brand-secondary"
                optional
              >
                <Input
                  id="brand-secondary"
                  type="text"
                  value={secondary}
                  onChange={(e) => setSecondary(e.target.value)}
                  placeholder="#666666"
                  maxLength={7}
                />
              </Field>
            </div>
            <Field
              label={t("group.brands.form.typography")}
              htmlFor="brand-typography"
              optional
              className="mt-4"
            >
              <select
                id="brand-typography"
                value={typography}
                onChange={(e) => setTypography(e.target.value)}
                className={cn(
                  "h-10 w-full rounded-md border border-ink-200 bg-canvas px-3.5 text-sm text-ink-900 transition-colors",
                  "hover:border-ink-300 focus:border-ink-300 focus:outline-none focus:ring-2 focus:ring-ink-900 focus:ring-offset-2 focus:ring-offset-canvas",
                )}
              >
                <option value="">{t("group.brands.form.typographyNone")}</option>
                <option value="serif">Serif</option>
                <option value="sans-serif">Sans-serif</option>
                <option value="mono">Monospace</option>
              </select>
            </Field>
          </div>
        </div>
        <SheetFooter>
          <Button variant="outline" onClick={onClose} disabled={isPending}>
            {t("common.cancel")}
          </Button>
          <Button
            onClick={() => void submit()}
            disabled={!name.trim() || isPending}
            isLoading={isPending}
          >
            {submitLabel}
          </Button>
        </SheetFooter>
      </SheetContent>
    </Sheet>
  );
}

// ---------------------------------------------------------------------------
// Encarts d'état — chargement · vide · erreur · hors-ligne · droit refusé.
// ---------------------------------------------------------------------------

function Notice({
  kind,
  title,
  description,
  action,
}: {
  kind: "denied" | "error" | "empty" | "offline";
  title: string;
  description: string;
  action?: React.ReactNode;
}) {
  if (kind === "empty") {
    return (
      <EmptyState
        icon={<Building2 className="h-6 w-6" />}
        title={title}
        description={description}
        action={action}
      />
    );
  }
  const icon =
    kind === "denied" ? (
      <Ban className="h-4 w-4" />
    ) : kind === "offline" ? (
      <LogOut className="h-4 w-4" />
    ) : (
      <LogIn className="h-4 w-4" />
    );
  return (
    <div className="rounded-lg border border-ink-200 bg-canvas-subtle/40 px-6 py-8">
      <div className="flex items-start gap-4">
        <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-canvas text-ink-700 ring-1 ring-ink-200">
          {icon}
        </span>
        <div className="min-w-0 flex-1">
          <p className="font-display text-lg font-medium tracking-tight text-ink-900">
            {title}
          </p>
          <p className="mt-1 max-w-prose text-sm text-ink-500">{description}</p>
          {action && <div className="mt-4">{action}</div>}
        </div>
      </div>
    </div>
  );
}