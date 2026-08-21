"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Building2,
  Plus,
  RefreshCw,
  Ban,
  LogOut,
  LogIn,
  ChevronRight,
  Pencil,
  Trash2,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Card,
  CardContent,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
} from "@/presentation/primitives";
import { useNetworkStatus } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { useT } from "@/i18n/i18n";
import { useGroupEstablishments } from "@/features/group-establishments/use-group-establishments";
import { EstablishmentFormSheet } from "@/features/group-establishments/establishment-form-sheet";
import { DeleteEstablishmentDialog } from "@/features/group-establishments/delete-establishment-dialog";
import type { GroupEstablishment } from "@hotel-erp/domain-types";

/**
 * /group/establishments — inventaire des établissements du groupe.
 *
 * Surface `(group)` — distincte du portail établissement (cf.
 * ADR-0031). Données : `GET /api/v1/group/establishments` (résolu
 * côté serveur par `EnsureGroupContext` à partir de `X-Group-Id`
 * émis par `HttpClient`).
 *
 * ## Direction visuelle (D-041 + charte skill)
 * - **Hero typographique** — titre IBM Plex Mono à gauche, action
 *   d'ajout à droite. Pas de bannière marketing.
 * - **Tableau à densité élevée** — chiffres en `font-mono`, libellés
 *   en `font-sans`, séparateurs `ink-100`. État (`status`) badge
 *   neutre — palette stricte `ink-*`, aucun accent saturé.
 * - **Six états obligatoires** (cf. `.claude/rules/interfaces.md`) —
 *   chargement (PageSpinner), vide métier (EmptyState), erreur
 *   (Notice + retry), hors-ligne (Notice + retry), droit refusé
 *   (Notice dédié), données périmées (spinner sur le bouton).
 * - **Motion sobre** — un seul `animate-spin` (sur Rafraîchir et
 *   pendant les mutations). Pas de reveal, pas de fade.
 * - **Pas d'écriture locale** (PowerSync / IndexedDB) — le portail
 *   groupe exige une connexion.
 */
export function EstablishmentsListingPage() {
  const router = useRouter();
  const t = useT();
  const { session, hydrated } = useSessionContext();
  const network = useNetworkStatus();
  const { data, isLoading, error, refetch, isFetching } = useGroupEstablishments();
  const [createOpen, setCreateOpen] = React.useState(false);
  const [editTarget, setEditTarget] = React.useState<GroupEstablishment | null>(null);
  const [deleteTarget, setDeleteTarget] = React.useState<GroupEstablishment | null>(
    null,
  );

  if (!hydrated) {
    return <PageSpinner label={t("group.establishments.loading")} />;
  }

  // Garde : session sans rattachement groupe. Le shell `GroupShell`
  // redirige normalement vers `/dashboard` — on garde un fallback
  // d'affichage pour les transitions (cf. A18).
  if (!session || !session.groupId) {
    return (
      <Notice
        kind="denied"
        title={t("group.establishments.noGroup.title")}
        description={t("group.establishments.noGroup.description")}
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/dashboard">
              {t("group.establishments.noGroup.action")}
            </Link>
          </Button>
        }
      />
    );
  }

  if (!network.online) {
    return (
      <Notice
        kind="offline"
        title={t("group.establishments.offline.title")}
        description={t("group.establishments.offline.description")}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
            leftIcon={<RefreshCw className="h-3.5 w-3.5" />}
          >
            {t("group.establishments.offline.retry")}
          </Button>
        }
      />
    );
  }

  if (isLoading || !data) {
    return <PageSpinner label={t("group.establishments.loading")} />;
  }

  if (error) {
    const denied =
      "status" in error && (error as { status?: number }).status === 403;
    if (denied) {
      return (
        <Notice
          kind="denied"
          title={t("group.establishments.denied.title")}
          description={t("group.establishments.denied.description")}
          action={
            <Button asChild variant="outline" size="sm">
              <Link href="/dashboard">
                {t("group.establishments.denied.action")}
              </Link>
            </Button>
          }
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.establishments.error.title")}
        description={t("group.establishments.error.description")}
        action={
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t("group.establishments.error.retry")}
          </Button>
        }
      />
    );
  }

  if (data.length === 0) {
    return (
      <>
        <Hero
          count={0}
          isStale={isFetching}
          onRefresh={() => void refetch()}
          onAdd={() => setCreateOpen(true)}
        />
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title={t("group.establishments.empty.title")}
          description={t("group.establishments.empty.description")}
          action={
            <Button
              variant="primary"
              size="md"
              onClick={() => setCreateOpen(true)}
              leftIcon={<Plus className="h-4 w-4" />}
            >
              {t("group.establishments.empty.action")}
            </Button>
          }
        />
        <EstablishmentFormSheet
          open={createOpen}
          onClose={() => setCreateOpen(false)}
          onCreated={(id) => router.push(`/group/establishments/${id}`)}
        />
      </>
    );
  }

  return (
    <>
      <Hero
        count={data.length}
        isStale={isFetching}
        onRefresh={() => void refetch()}
        onAdd={() => setCreateOpen(true)}
      />

      <Card>
        <CardContent className="px-0 py-0">
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-ink-100 text-left">
                  <Th>{t("group.establishments.table.name")}</Th>
                  <Th>{t("group.establishments.table.country")}</Th>
                  <Th align="right">
                    {t("group.establishments.table.currency")}
                  </Th>
                  <Th>{t("group.establishments.table.category")}</Th>
                  <Th>{t("group.establishments.table.status")}</Th>
                  <Th align="right" className="w-[1%] whitespace-nowrap">
                    {t("group.establishments.table.actions")}
                  </Th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {data.map((est) => (
                  <EstablishmentRow
                    key={est.id}
                    est={est}
                    onOpen={() => router.push(`/group/establishments/${est.id}`)}
                    onEdit={() => setEditTarget(est)}
                    onDelete={() => setDeleteTarget(est)}
                  />
                ))}
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>

      <EstablishmentFormSheet
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        onCreated={(id) => router.push(`/group/establishments/${id}`)}
      />
      <EstablishmentFormSheet
        establishment={editTarget ?? undefined}
        open={!!editTarget}
        onClose={() => setEditTarget(null)}
      />
      <DeleteEstablishmentDialog
        establishment={deleteTarget}
        open={!!deleteTarget}
        onClose={() => setDeleteTarget(null)}
        onDeleted={() => {
          // Pas de navigation — on reste sur la liste, l'élément
          // disparaît par invalidation du cache (use-mutations.ts).
        }}
      />
    </>
  );
}

// ---------------------------------------------------------------------------
// Hero — titre + compteur + action principale
// ---------------------------------------------------------------------------

function Hero({
  count,
  isStale,
  onRefresh,
  onAdd,
}: {
  count: number;
  isStale: boolean;
  onRefresh: () => void;
  onAdd: () => void;
}) {
  const t = useT();
  return (
    <section className="border-b border-ink-100 pb-8">
      <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
        <div className="min-w-0">
          <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
            {t("group.establishments.kicker")}
          </p>
          <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
            {t("group.establishments.title")}
          </h1>
          <p className="mt-2 max-w-2xl text-sm text-ink-500">
            {t("group.establishments.subtitle")}
          </p>
          <p className="mt-3 font-mono text-xs tabular-nums text-ink-700">
            {t("group.establishments.count", { count })}
          </p>
        </div>

        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={onRefresh}
            aria-label={t("group.establishments.refresh")}
            className={cn(
              "inline-flex items-center gap-2 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors",
              "hover:border-ink-300 hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            <RefreshCw
              className={cn("h-3.5 w-3.5", isStale && "animate-spin")}
            />
            {isStale
              ? t("group.establishments.outdated.refreshing")
              : t("group.establishments.refresh")}
          </button>
          <Button
            variant="primary"
            size="md"
            onClick={onAdd}
            leftIcon={<Plus className="h-4 w-4" />}
          >
            {t("group.establishments.add")}
          </Button>
        </div>
      </div>
    </section>
  );
}

// ---------------------------------------------------------------------------
// Ligne du tableau
// ---------------------------------------------------------------------------

function EstablishmentRow({
  est,
  onOpen,
  onEdit,
  onDelete,
}: {
  est: GroupEstablishment;
  onOpen: () => void;
  onEdit: () => void;
  onDelete: () => void;
}) {
  const t = useT();
  return (
    <tr className="group hover:bg-canvas-subtle/30">
      <Td>
        <Link
          href={`/group/establishments/${est.id}`}
          className="font-medium text-ink-900 hover:underline"
        >
          {est.name}
        </Link>
        {est.legal_name && (
          <p className="mt-0.5 font-mono text-[10px] text-ink-500">
            {est.legal_name}
          </p>
        )}
      </Td>
      <Td>
        <span className="font-mono text-xs tabular-nums uppercase text-ink-700">
          {est.country_code ?? t("group.establishments.status.unknown")}
        </span>
      </Td>
      <Td align="right">
        <span className="font-mono text-sm tabular-nums text-ink-900">
          {est.currency}
        </span>
      </Td>
      <Td>
        <span className="text-sm text-ink-700">
          {est.category ?? t("group.establishments.status.unknown")}
        </span>
      </Td>
      <Td>
        <StatusBadge status={est.status} />
      </Td>
      <Td align="right" className="whitespace-nowrap">
        <div className="flex items-center justify-end gap-1">
          <button
            type="button"
            onClick={onEdit}
            aria-label={t("group.establishments.edit")}
            className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
          >
            <Pencil className="h-3.5 w-3.5" />
          </button>
          <button
            type="button"
            onClick={onDelete}
            aria-label={t("group.establishments.delete")}
            className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ruby-700"
          >
            <Trash2 className="h-3.5 w-3.5" />
          </button>
          <button
            type="button"
            onClick={onOpen}
            className={cn(
              "inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-ink-600 transition-colors",
              "hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            <ChevronRight className="h-3.5 w-3.5" />
          </button>
        </div>
      </Td>
    </tr>
  );
}

const KNOWN_STATUSES: readonly GroupEstablishment["status"][] = [
  "draft",
  "pending_validation",
  "active",
  "paused",
  "rejected",
  "archived",
];

function StatusBadge({ status }: { status: GroupEstablishment["status"] }) {
  const t = useT();
  // Palette neutre stricte : on n'utilise pas la couleur comme
  // signal principal — c'est le libellé qui porte la sémantique.
  // `pending_validation` et `rejected` restent la seule exception :
  // GR-4 en fait une étape bloquante (l'établissement est
  // inexploitable), assez importante pour justifier un accent —
  // toujours en plus du libellé explicite, jamais à sa place.
  const variant: "neutral" | "muted" | "warning" | "danger" =
    status === "active"
      ? "neutral"
      : status === "pending_validation"
        ? "warning"
        : status === "rejected"
          ? "danger"
          : "muted";
  const labelKey = KNOWN_STATUSES.includes(status)
    ? `group.establishments.status.${status}`
    : "group.establishments.status.unknown";
  return <Badge variant={variant}>{t(labelKey)}</Badge>;
}

// ---------------------------------------------------------------------------
// Helpers (table)
// ---------------------------------------------------------------------------

function Th({
  children,
  align,
  className,
}: {
  children: React.ReactNode;
  align?: "left" | "right";
  className?: string;
}) {
  return (
    <th
      scope="col"
      className={cn(
        "px-6 py-3 font-mono text-[10px] font-medium uppercase tracking-[0.15em] text-ink-500",
        align === "right" ? "text-right" : "text-left",
        className,
      )}
    >
      {children}
    </th>
  );
}

function Td({
  children,
  align,
  className,
}: {
  children: React.ReactNode;
  align?: "left" | "right";
  className?: string;
}) {
  return (
    <td
      className={cn(
        "px-6 py-4 text-sm text-ink-700",
        align === "right" && "text-right",
        className,
      )}
    >
      {children}
    </td>
  );
}

// ---------------------------------------------------------------------------
// Notice — encart compact pour les états non-vides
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

// Fin du fichier.