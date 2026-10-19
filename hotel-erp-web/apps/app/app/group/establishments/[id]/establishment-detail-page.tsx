"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Building2,
  ArrowLeft,
  RefreshCw,
  Pencil,
  Trash2,
  Ban,
  LogIn,
  LogOut,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { setActiveEstablishment } from "@hotel-erp/state";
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
import { useGroupEstablishment } from "@/features/group-establishments/use-establishment";
import { EstablishmentFormSheet } from "@/features/group-establishments/establishment-form-sheet";
import { DeleteEstablishmentDialog } from "@/features/group-establishments/delete-establishment-dialog";

/**
 * /group/establishments/[id] — fiche descriptive d'un établissement.
 *
 * Le portail groupe **ne consulte jamais** l'exploitation d'un
 * hôtel (P4) ; cette fiche décrit strictement la **structure**
 * (M1 — identité, classement, devise, état opérationnel). Toute
 * donnée dynamique (chambres, réservations, folio) reste dans le
 * portail établissement.
 *
 * Données : `GET /api/v1/group/establishments/{id}` via
 * `GroupClient.getEstablishment(id)`. Périmètre résolu serveur
 * via `X-Group-Id` — l'écran ne reçoit jamais d'identifiant de
 * groupe en paramètre.
 */
export function EstablishmentDetailPage({ id }: { id: string }) {
  const router = useRouter();
  const t = useT();
  const { session, hydrated } = useSessionContext();
  const network = useNetworkStatus();
  const { data, isLoading, error, refetch, isFetching } = useGroupEstablishment(id);
  const [editOpen, setEditOpen] = React.useState(false);
  const [deleteOpen, setDeleteOpen] = React.useState(false);

  if (!hydrated) {
    return <PageSpinner label={t("group.establishments.detail.loading")} />;
  }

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

  // D-093 — Le bouton "Voir exploitation" n'apparaît que si l'user
  // est aussi directeur/administrateur d'un établissement — sinon le
  // lien mènerait à une page où il n'a aucun droit. On regarde
  // dans `session.user.establishments` (la source de vérité côté
  // front, dénormalisée par /auth/me).
  const canViewOperations = (session.user.establishments ?? []).some(
    (e) => e.id === id,
  );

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
    return <PageSpinner label={t("group.establishments.detail.loading")} />;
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
    // 404 — établissement archivé, supprimé, ou rattaché à un autre
    // groupe. On propose un retour à la liste.
    const notFound =
      "status" in error && (error as { status?: number }).status === 404;
    if (notFound) {
      return (
        <Notice
          kind="empty"
          title={t("group.establishments.detail.notFound.title")}
          description={t("group.establishments.detail.notFound.description")}
          action={
            <Button asChild variant="outline" size="sm">
              <Link href="/group/establishments">
                {t("group.establishments.detail.notFound.action")}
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

  return (
    <>
      <Hero
        name={data.name}
        legalName={data.legal_name}
        status={data.status}
        isStale={isFetching}
        onRefresh={() => void refetch()}
        onBack={() => router.push("/group/establishments")}
        onEdit={() => setEditOpen(true)}
        onDelete={() => setDeleteOpen(true)}
        canViewOperations={canViewOperations}
        onViewOperations={() => {
          // Bascule le contexte exploitation sur cet établissement, puis
          // navigue vers `/dashboard`. Le middleware
          // `ScopeToCurrentEstablishment` côté API lira le
          // `X-Establishment-Id` actif pour filtrer les données.
          setActiveEstablishment(id);
          router.push("/dashboard");
        }}
      />

      <div className="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <Card>
          <CardContent>
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.establishments.detail.identity.title")}
            </h2>
            <dl className="mt-4 space-y-3">
              <DataRow
                label={t("group.establishments.detail.identity.commercialName")}
                value={data.name}
              />
              <DataRow
                label={t("group.establishments.detail.identity.legalName")}
                value={data.legal_name}
              />
              <DataRow
                label={t("group.establishments.detail.identity.taxId")}
                value={data.tax_id}
                mono
              />
              <DataRow
                label={t("group.establishments.detail.identity.country")}
                value={data.country_code}
                mono
              />
              <DataRow
                label={t("group.establishments.detail.identity.category")}
                value={data.category}
              />
            </dl>
          </CardContent>
        </Card>

        <Card>
          <CardContent>
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.establishments.detail.operation.title")}
            </h2>
            <dl className="mt-4 space-y-3">
              <DataRow
                label={t("group.establishments.detail.operation.currency")}
                value={data.currency}
                mono
              />
              <DataRow
                label={t("group.establishments.detail.operation.timezone")}
                value={data.timezone}
                mono
              />
              <DataRow
                label={t("group.establishments.detail.operation.checkIn")}
                value={data.check_in_time}
                mono
              />
              <DataRow
                label={t("group.establishments.detail.operation.checkOut")}
                value={data.check_out_time}
                mono
              />
              <DataRow
                label={t("group.establishments.detail.operation.starRating")}
                value={
                  data.star_rating !== null
                    ? `${data.star_rating} ★`
                    : null
                }
              />
            </dl>
          </CardContent>
        </Card>
      </div>

      <Card className="mt-6">
        <CardContent>
          <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
            {t("group.establishments.detail.status.title")}
          </h2>
          <p className="mt-2 max-w-prose text-sm text-ink-500">
            {t("group.establishments.detail.status.description")}
          </p>
          {/* GR-4 (21 août 2026) — un établissement `pending_validation`
              ou `rejected` reste inexploitable. Un badge seul ne le dit
              pas assez fort : l'opérateur doit comprendre POURQUOI son
              hôtel n'apparaît nulle part côté exploitation. */}
          {data.status === "pending_validation" && (
            <div className="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3">
              <p className="text-sm font-medium text-amber-900">
                {t("group.establishments.detail.status.pendingValidation.title")}
              </p>
              <p className="mt-1 text-sm text-amber-800">
                {t("group.establishments.detail.status.pendingValidation.description")}
              </p>
            </div>
          )}
          {data.status === "rejected" && (
            <div className="mt-4 rounded-md border border-ruby-200 bg-ruby-50 px-4 py-3">
              <p className="text-sm font-medium text-ruby-900">
                {t("group.establishments.detail.status.rejected.title")}
              </p>
              <p className="mt-1 text-sm text-ruby-800">
                {t("group.establishments.detail.status.rejected.description")}
              </p>
            </div>
          )}
        </CardContent>
      </Card>

      <EstablishmentFormSheet
        establishment={data}
        open={editOpen}
        onClose={() => setEditOpen(false)}
      />
      <DeleteEstablishmentDialog
        establishment={data}
        open={deleteOpen}
        onClose={() => setDeleteOpen(false)}
        onDeleted={() => router.push("/group/establishments")}
      />
    </>
  );
}

// ---------------------------------------------------------------------------
// Hero
// ---------------------------------------------------------------------------

function Hero({
  name,
  legalName,
  status,
  isStale,
  onRefresh,
  onBack,
  onEdit,
  onDelete,
  onViewOperations,
  canViewOperations,
}: {
  name: string;
  legalName: string | null;
  status: "draft" | "pending_validation" | "active" | "paused" | "rejected" | "archived";
  isStale: boolean;
  onRefresh: () => void;
  onBack: () => void;
  onEdit: () => void;
  onDelete: () => void;
  /** D-093 — Ouvre le portail exploitation pour cet établissement. */
  onViewOperations: () => void;
  /** Vrai si l'user a un rôle exploitation sur cet établissement. */
  canViewOperations: boolean;
}) {
  const t = useT();
  return (
    <section className="border-b border-ink-100 pb-8">
      <button
        type="button"
        onClick={onBack}
        className="inline-flex items-center gap-1.5 text-xs font-medium text-ink-500 transition-colors hover:text-ink-900"
      >
        <ArrowLeft className="h-3.5 w-3.5" />
        {t("group.establishments.back")}
      </button>

      <div className="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
        <div className="min-w-0">
          <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
            {t("group.establishments.detail.kicker")}
          </p>
          <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
            {name}
          </h1>
          {legalName && (
            <p className="mt-1 font-mono text-xs text-ink-500">{legalName}</p>
          )}
          <div className="mt-3">
            <StatusBadge status={status} />
          </div>
        </div>

        <div className="flex items-center gap-2">
          {/*
            D-093 — Bouton "Voir exploitation" affiché **uniquement**
            si l'user a un rôle exploitation sur cet établissement
            (director, head_receptionist, …). Sans cette condition, le
            bouton mènerait à `/dashboard` où l'user n'a aucun droit
            (et où le middleware renverrait 403 ou un écran vide).
            Cliquer bascule le `X-Establishment-Id` actif sur cet
            établissement (cf. `useSetActiveEstablishment`).
          */}
          {canViewOperations && (
            <Button
              variant="primary"
              size="md"
              onClick={onViewOperations}
              leftIcon={<LogIn className="h-4 w-4" />}
            >
              {t("group.establishments.viewOperations")}
            </Button>
          )}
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
            variant="outline"
            size="md"
            onClick={onEdit}
            leftIcon={<Pencil className="h-4 w-4" />}
          >
            {t("group.establishments.edit")}
          </Button>
          <Button
            variant="outline"
            size="md"
            onClick={onDelete}
            leftIcon={<Trash2 className="h-4 w-4" />}
          >
            {t("group.establishments.delete")}
          </Button>
        </div>
      </div>
    </section>
  );
}

function StatusBadge({
  status,
}: {
  status: "draft" | "pending_validation" | "active" | "paused" | "rejected" | "archived";
}) {
  const t = useT();
  const variant: "neutral" | "muted" | "warning" | "danger" =
    status === "active"
      ? "neutral"
      : status === "pending_validation"
        ? "warning"
        : status === "rejected"
          ? "danger"
          : "muted";
  const labelKey = `group.establishments.status.${status}`;
  return <Badge variant={variant}>{t(labelKey)}</Badge>;
}

function DataRow({
  label,
  value,
  mono,
}: {
  label: string;
  value: string | null;
  mono?: boolean;
}) {
  const t = useT();
  const display = value && value.length > 0 ? value : t("group.establishments.status.unknown");
  return (
    <div className="flex items-baseline justify-between gap-4 border-b border-ink-100 pb-3 last:border-b-0 last:pb-0">
      <dt className="text-xs uppercase tracking-[0.15em] text-ink-500">{label}</dt>
      <dd
        className={cn(
          "text-right text-sm text-ink-900",
          mono && "font-mono tabular-nums",
        )}
      >
        {display}
      </dd>
    </div>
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