"use client";

import * as React from "react";
import Link from "next/link";
import {
  ArrowLeft,
  Ban,
  LogIn,
  LogOut,
  Palette,
  RefreshCw,
  Save,
  Trash2,
  Building2,
  Tag,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Button,
  Card,
  CardContent,
  EmptyState,
  Field,
  Input,
  PageSpinner,
  Textarea,
  Badge,
  ConfirmDialog,
} from "@/presentation/primitives";
import { useNetworkStatus } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { useGroupBrand } from "@/features/group-brands/use-group-brands";
import {
  useUpdateGroupBrand,
  useDeleteGroupBrand,
} from "@/features/group-brands/use-mutations";
import { useT } from "@/i18n/i18n";

/**
 * `/group/brands/[id]` — fiche Marque (D-006) du portail groupe.
 *
 * Surface `(group)`. Une marque n'a ni portail, ni rôles, ni données
 * d'exploitation : la fiche se contente de présenter identité, charte
 * graphique et compteur d'établissements rattachés. Pas d'écriture
 * locale.
 *
 * ## Direction visuelle
 * - Palette neutre stricte, accordéon typographique (kicker + display
 *   + meta) — cohérence avec `group/brands` et `group/dashboard`.
 * - Signature : la **pavé bicolore** pleine largeur en tête, qui met
 *   en regard la couleur primaire et la couleur secondaire (quand
 *   la charte est renseignée). Quand elle est vide, pavé neutre.
 * - Six états obligatoires : chargement, vide (introuvable), erreur
 *   avec retry, hors-ligne, droit refusé, données périmées.
 */
export function BrandDetailPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const t = useT();
  const { session, hydrated } = useSessionContext();
  const network = useNetworkStatus();
  const [id, setId] = React.useState<string | null>(null);

  React.useEffect(() => {
    let cancelled = false;
    void params.then((p) => {
      if (!cancelled) setId(p.id);
    });
    return () => {
      cancelled = true;
    };
  }, [params]);

  const { data, isLoading, error, refetch, isFetching } = useGroupBrand(
    id ?? undefined,
  );
  const updateMutation = useUpdateGroupBrand();
  const deleteMutation = useDeleteGroupBrand();
  const [confirmDelete, setConfirmDelete] = React.useState(false);

  // Le formulaire vit dans un état local : on n'écrit dans le store
  // qu'au moment où l'utilisateur appuie sur Enregistrer.
  const [name, setName] = React.useState("");
  const [desc, setDesc] = React.useState("");
  const [primary, setPrimary] = React.useState("");
  const [secondary, setSecondary] = React.useState("");
  const [typography, setTypography] = React.useState("");
  const [dirty, setDirty] = React.useState(false);

  React.useEffect(() => {
    if (!data) return;
    setName(data.name);
    setDesc(data.description ?? "");
    setPrimary(data.charter?.primary_color ?? "");
    setSecondary(data.charter?.secondary_color ?? "");
    setTypography(data.charter?.typography ?? "");
    setDirty(false);
  }, [data]);

  if (!hydrated) {
    return <PageSpinner label={t("group.brands.detail.loading")} />;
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

  if (!id) {
    return <PageSpinner label={t("group.brands.detail.loading")} />;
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
    return <PageSpinner label={t("group.brands.detail.loading")} />;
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
    const notFound =
      "status" in error && (error as { status?: number }).status === 404;
    if (notFound) {
      return (
        <Notice
          kind="empty"
          title={t("group.brands.detail.notFound.title")}
          description={t("group.brands.detail.notFound.description")}
          action={
            <Button asChild variant="outline" size="sm">
              <Link href="/group/brands">{t("group.brands.detail.notFound.action")}</Link>
            </Button>
          }
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.brands.error.title")}
        description={t("group.brands.error.description")}
        action={
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t("group.brands.error.retry")}
          </Button>
        }
      />
    );
  }

  const brand = data;
  const charter = brand.charter;
  const isStale = isFetching;
  const count = brand.establishment_count ?? 0;

  const submit = async () => {
    if (!name.trim()) return;
    const newCharter =
      primary || secondary || typography
        ? {
            primary_color: primary || null,
            secondary_color: secondary || null,
            typography: typography || null,
          }
        : null;
    await updateMutation.mutateAsync({
      id: brand.id,
      input: {
        name: name.trim(),
        description: desc.trim() || null,
        charter: newCharter,
      },
    });
    setDirty(false);
  };

  const remove = async () => {
    await deleteMutation.mutateAsync(brand.id);
    setConfirmDelete(false);
  };

  return (
    <div className="space-y-10">
      <Link
        href="/group/brands"
        className="inline-flex items-center gap-1.5 text-xs font-medium text-ink-500 transition-colors hover:text-ink-900"
      >
        <ArrowLeft className="h-3.5 w-3.5" />
        {t("group.brands.detail.back")}
      </Link>

      {/* Tête — pavé bicolore + identité */}
      <section className="border-b border-ink-100 pb-10">
        <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
          <div className="min-w-0">
            <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
              {t("group.brands.detail.kicker")}
            </p>
            <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
              {brand.name}
            </h1>
            <div className="mt-3 flex items-center gap-2">
              <StatusBadge status={brand.status} />
              <span className="font-mono text-[10px] uppercase tracking-[0.15em] text-ink-400">
                {t("group.brands.list.establishments", { count })}
              </span>
            </div>
          </div>

          <button
            type="button"
            onClick={() => void refetch()}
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
        </div>

        <CharterPavilion
          primary={charter?.primary_color ?? null}
          secondary={charter?.secondary_color ?? null}
        />
      </section>

      {/* Formulaire d'édition */}
      <Card>
        <CardContent className="px-6 py-6">
          <header className="mb-5">
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.brands.detail.identity.title")}
            </h2>
            <p className="mt-1 text-xs text-ink-500">
              {t("group.brands.detail.identity.subtitle")}
            </p>
          </header>

          <div className="space-y-5">
            <Field
              label={t("group.brands.form.name")}
              htmlFor="brand-name"
              required
            >
              <Input
                id="brand-name"
                value={name}
                onChange={(e) => {
                  setName(e.target.value);
                  setDirty(true);
                }}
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
                onChange={(e) => {
                  setDesc(e.target.value);
                  setDirty(true);
                }}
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
                    onChange={(e) => {
                      setPrimary(e.target.value);
                      setDirty(true);
                    }}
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
                    onChange={(e) => {
                      setSecondary(e.target.value);
                      setDirty(true);
                    }}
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
                  onChange={(e) => {
                    setTypography(e.target.value);
                    setDirty(true);
                  }}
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

            <div className="flex items-center justify-between border-t border-ink-100 pt-5">
              <Button
                type="button"
                variant="outline"
                leftIcon={<Trash2 className="h-3.5 w-3.5" />}
                onClick={() => setConfirmDelete(true)}
              >
                {t("common.delete")}
              </Button>
              <div className="flex items-center gap-2">
                {dirty && (
                  <span className="text-xs text-ink-500">
                    {t("group.brands.detail.unsaved")}
                  </span>
                )}
                <Button
                  onClick={() => void submit()}
                  disabled={!dirty || !name.trim() || updateMutation.isPending}
                  isLoading={updateMutation.isPending}
                  leftIcon={<Save className="h-4 w-4" />}
                >
                  {t("common.save")}
                </Button>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Vue établissements rattachés — affichage déclaratif, sans
          liste (la liste des établissements est portée par l'écran
          Établissements ; ici, on se contente du compteur officiel). */}
      <Card>
        <CardContent className="px-6 py-6">
          <header className="mb-4">
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.brands.detail.scope.title")}
            </h2>
            <p className="mt-1 text-xs text-ink-500">
              {t("group.brands.detail.scope.subtitle")}
            </p>
          </header>
          <div className="flex items-center gap-3 rounded-md border border-ink-100 bg-canvas-subtle/40 px-4 py-3">
            <Building2 className="h-4 w-4 text-ink-500" aria-hidden />
            <p className="font-display text-2xl tabular-nums text-ink-900">
              {count}
            </p>
            <p className="text-sm text-ink-500">
              {t("group.brands.list.establishments", { count })}
            </p>
          </div>
        </CardContent>
      </Card>

      <ConfirmDialog
        open={confirmDelete}
        onClose={() => setConfirmDelete(false)}
        title={t("group.brands.detail.deleteTitle")}
        description={t("group.brands.detail.deleteDescription")}
        confirmLabel={t("common.delete")}
        cancelLabel={t("common.cancel")}
        variant="destructive"
        loading={deleteMutation.isPending}
        onConfirm={() => void remove()}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// Pavé bicolore — la signature de la fiche.
// ---------------------------------------------------------------------------

function CharterPavilion({
  primary,
  secondary,
}: {
  primary: string | null;
  secondary: string | null;
}) {
  const a = primary ?? null;
  const b = secondary ?? null;
  const useCharter = !!a && !!b;
  return (
    <div
      aria-hidden
      className="mt-10 flex h-3 w-full overflow-hidden rounded-full ring-1 ring-ink-200"
    >
      <div
        className="h-full w-1/2 bg-ink-100"
        style={useCharter ? { backgroundColor: a ?? undefined } : undefined}
      />
      <div
        className="h-full w-1/2 bg-ink-300"
        style={useCharter ? { backgroundColor: b ?? undefined } : undefined}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// Statut — badge sémantique minimal.
// ---------------------------------------------------------------------------

function StatusBadge({ status }: { status: "active" | "paused" | "archived" }) {
  const t = useT();
  if (status === "active") {
    return (
      <Badge variant="neutral" size="sm">
        <Tag className="h-3 w-3" />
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
        icon={<Palette className="h-6 w-6" />}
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