"use client";

import * as React from "react";
import Link from "next/link";
import {
  CreditCard,
  RefreshCw,
  AlertTriangle,
  CircleSlash,
  Pause,
  Play,
  X,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Card,
  CardContent,
  Button,
  Badge,
  PageSpinner,
} from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { useNetworkStatus } from "@hotel-erp/state";
import { useGroupSubscription } from "@/features/group-subscription/use-group-subscription";
import { useT } from "@/i18n/i18n";

/**
 * /group/subscription — consultation de la souscription du groupe.
 *
 * Surface `(group)` — distincte du portail établissement (cf. ADR-0031).
 *
 * ## Direction visuelle (D-041 + charte skill)
 * - **Palette neutre stricte** — uniquement `ink-*` + `canvas*`. Aucun
 *   `gold`, `ruby`, `emerald`. C'est l'écran sobre par construction :
 *   un sous-écran « état de la souscription », pas un configurateur.
 * - **Pas de sélecteur de plan, pas de CTA d'achat** — c'est de la
 *   consultation. Les actions de cycle de vie sont désactivées tant
 *   que le câblage backend n'est pas corrigé (audit du 9 août 2026,
 *   §m-1) — chaque bouton porte un libellé explicite « Indisponible —
 *   consolidation en cours ».
 * - **Six états obligatoires** (cf. `.claude/rules/interfaces.md`) —
 *   chargement (PageSpinner), vide motivé (EmptyState), erreur
 *   (EmptyState avec retry), hors-ligne (Notice + retry), droit refusé
 *   (Notice denied), données périmées (bouton Actualiser avec
 *   spinner).
 * - **Motion sobre** — un seul `animate-spin` (sur le bouton
 *   recharger). Pas de reveal, pas de fade.
 *
 * ## État nominal
 *
 * Aujourd'hui (audit du 9 août 2026, C-1), le hook est désactivé :
 * l'écran affiche l'état vide motivé. Pas un écran vide, pas un
 * message d'erreur système — un libellé métier qui dit pourquoi et
 * quelle est l'action suivante (contacter le support).
 */
export default function SubscriptionPage() {
  const t = useT();
  const { session, hydrated } = useSessionContext();
  const network = useNetworkStatus();
  // `enabled` reste `false` tant que le câblage backend n'est pas
  // corrigé — cf. commentaire du hook `useGroupSubscription`. Une fois
  // l'audit C-1 remédié, basculer ce paramètre à `true` et l'écran
  // basculera automatiquement sur l'état « souscription consultable »
  // (avec fallback sur l'état vide si le backend répond malgré tout
  // 404 / 500).
  const { data, isLoading, error, refetch, isFetching } =
    useGroupSubscription({ enabled: false });

  if (!hydrated) {
    return <PageSpinner label={t("group.subscription.loading")} />;
  }

  // Garde : session non rattachée à un groupe. Couvre le cas où
  // l'utilisateur a deux rattachements et bascule sur le portail
  // groupe sans avoir activé son groupId.
  if (!session || !session.groupId) {
    return (
      <Notice
        kind="denied"
        title={t("group.subscription.denied.noGroup.title")}
        description={t("group.subscription.denied.noGroup.description")}
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/dashboard">
              {t("group.subscription.denied.noGroup.action")}
            </Link>
          </Button>
        }
      />
    );
  }

  // Hors-ligne d'abord : on n'essaie même pas de recharger, on affiche
  // un bandeau stable plutôt qu'un écran vide (règle : « jamais
  // d'écran vide parce que le réseau est tombé »).
  if (!network.online) {
    return (
      <Notice
        kind="offline"
        title={t("group.subscription.offline.title")}
        description={t("group.subscription.offline.description")}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
            leftIcon={
              <RefreshCw
                className={cn("h-3.5 w-3.5", isFetching && "animate-spin")}
              />
            }
          >
            {t("group.subscription.action.refresh")}
          </Button>
        }
      />
    );
  }

  // Chargement : on a déclenché la requête (uniquement si `enabled`
  // a été basculé à `true` après remédiation de l'audit C-1).
  if (isLoading) {
    return <PageSpinner label={t("group.subscription.loading")} />;
  }

  // Erreur — 403, 500, etc. Distingue le refus de droit de l'erreur
  // technique pour adapter le ton et la prochaine action.
  if (error) {
    const denied =
      "status" in error && (error as { status?: number }).status === 403;
    if (denied) {
      return (
        <Notice
          kind="denied"
          title={t("group.subscription.denied.title")}
          description={t("group.subscription.denied.description")}
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.subscription.error.title")}
        description={t("group.subscription.error.description")}
        action={
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t("group.subscription.action.retry")}
          </Button>
        }
      />
    );
  }

  // État vide motivé — état nominal actuel (audit C-1).
  //
  // On l'affiche dans deux cas :
  //   1. la requête n'a jamais été émise (`!isFetched` parce que
  //      `enabled: false`) — c'est le cas nominal tant que le
  //      câblage backend est cassé ;
  //   2. la requête a été émise (après remédiation) et a renvoyé
  //      `null` / 404 — pas de souscription consolidée disponible.
  //
  // Dans les deux cas, le même libellé métier s'applique : la
  // souscription du groupe n'est pas encore consultable, et la
  // prochaine action est de contacter le support.
  if (!data) {
    return (
      <Notice
        kind="empty"
        title={t("group.subscription.empty.title")}
        description={t("group.subscription.empty.description")}
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/group/support">
              {t("group.subscription.empty.action")}
            </Link>
          </Button>
        }
      />
    );
  }

  // Souscription consultable — le câblage backend a été corrigé.
  // L'écran se contente de présenter la donnée avec une action de
  // rafraîchissement explicite. Les boutons de cycle de vie restent
  // désactivés tant que les actions `change-plan / suspend /
  // reactivate / cancel` ne sont pas elles aussi corrigées
  // (audit §m-1 : elles attendent `subscription_id` dans le body).
  return (
    <SubscriptionView
      data={data}
      isStale={isFetching}
      onRefresh={() => void refetch()}
    />
  );
}

// ---------------------------------------------------------------------------
// Vue souscription — sobre, consultation seule. Actions désactivées.
// ---------------------------------------------------------------------------

interface SubscriptionViewProps {
  data: NonNullable<
    ReturnType<typeof useGroupSubscription>["data"]
  >;
  isStale: boolean;
  onRefresh: () => void;
}

function SubscriptionView({ data, isStale, onRefresh }: SubscriptionViewProps) {
  const t = useT();
  const statusVariant = STATUS_VARIANT[data.status];
  return (
    <div className="space-y-10">
      {/* Hero — titre sobre, pas de bannière marketing */}
      <header className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6 border-b border-ink-100 pb-10">
        <div className="min-w-0">
          <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
            {t("group.subscription.kicker")}
          </p>
          <h1 className="mt-3 font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
            {t("group.subscription.title")}
          </h1>
          {data.plan ? (
            <p className="mt-2 font-display text-sm text-ink-700">
              {data.plan.name}
            </p>
          ) : (
            <p className="mt-2 text-sm text-ink-500">
              {t("group.subscription.planUnset")}
            </p>
          )}
        </div>

        <div className="flex items-center gap-3">
          <Badge variant={statusVariant} dot>
            {t(`group.subscription.status.${data.status}`)}
          </Badge>
          <button
            type="button"
            onClick={onRefresh}
            aria-label={t("group.subscription.action.refresh")}
            className={cn(
              "inline-flex items-center gap-2 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors",
              "hover:border-ink-300 hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            <RefreshCw className={cn("h-3.5 w-3.5", isStale && "animate-spin")} />
            {t("group.subscription.action.refresh")}
          </button>
        </div>
      </header>

      {/* Faits — période, statut, plan. Pas de sélecteur. */}
      <Card>
        <CardContent className="px-6 py-6">
          <dl className="grid grid-cols-1 gap-x-12 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
            <Field
              label={t("group.subscription.fields.status")}
              value={
                <Badge variant={statusVariant} dot>
                  {t(`group.subscription.status.${data.status}`)}
                </Badge>
              }
            />
            <Field
              label={t("group.subscription.fields.periodEnd")}
              value={
                data.current_period_ends_at
                  ? formatDate(data.current_period_ends_at)
                  : t("group.subscription.fields.notSet")
              }
            />
            <Field
              label={t("group.subscription.fields.trialEnd")}
              value={
                data.trial_ends_at
                  ? formatDate(data.trial_ends_at)
                  : t("group.subscription.fields.notSet")
              }
            />
            <Field
              label={t("group.subscription.fields.suspendedAt")}
              value={
                data.suspended_at
                  ? formatDate(data.suspended_at)
                  : t("group.subscription.fields.notSet")
              }
            />
            <Field
              label={t("group.subscription.fields.suspensionReason")}
              value={
                data.suspension_reason ??
                t("group.subscription.fields.notSet")
              }
            />
            <Field
              label={t("group.subscription.fields.cancelAtPeriodEnd")}
              value={
                data.cancel_at_period_end
                  ? t("group.subscription.fields.yes")
                  : t("group.subscription.fields.no")
              }
            />
          </dl>
        </CardContent>
      </Card>

      {/* Actions — désactivées tant que l'audit §m-1 n'est pas remédié */}
      <Card>
        <CardContent className="space-y-4 px-6 py-6">
          <header>
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.subscription.actions.title")}
            </h2>
            <p className="mt-1 max-w-prose text-sm text-ink-500">
              {t("group.subscription.actions.disabledHint")}
            </p>
          </header>
          <div className="flex flex-wrap gap-2">
            <Button
              variant="outline"
              size="sm"
              disabled
              leftIcon={<CreditCard className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.changePlan")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled
              leftIcon={<Pause className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.suspend")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled
              leftIcon={<Play className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.reactivate")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled
              leftIcon={<X className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.cancel")}
            </Button>
          </div>
          <p className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-400">
            {t("group.subscription.actions.disabledBadge")}
          </p>
        </CardContent>
      </Card>
    </div>
  );
}

// ---------------------------------------------------------------------------
// Helpers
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
  // Pour « empty », on garde un encart centré avec icône — un
  // utilisateur qui arrive sur cet écran doit comprendre pourquoi il
  // ne voit rien et quoi faire. C'est l'application du principe
  // « l'état vide dit pourquoi et quelle est l'action suivante ».
  if (kind === "empty") {
    return (
      <div className="rounded-lg border border-dashed border-ink-200 bg-canvas-subtle/40 px-6 py-16">
        <div className="mx-auto flex max-w-lg flex-col items-center text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-ink-500 ring-1 ring-ink-200">
            <CreditCard className="h-5 w-5" />
          </span>
          <h2 className="mt-5 font-display text-2xl font-medium tracking-tight text-ink-900">
            {title}
          </h2>
          <p className="mt-3 max-w-md text-sm leading-relaxed text-ink-500">
            {description}
          </p>
          {action && <div className="mt-6">{action}</div>}
        </div>
      </div>
    );
  }
  const icon =
    kind === "denied" ? (
      <CircleSlash className="h-4 w-4" />
    ) : kind === "offline" ? (
      <AlertTriangle className="h-4 w-4" />
    ) : (
      <AlertTriangle className="h-4 w-4" />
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

function Field({
  label,
  value,
}: {
  label: string;
  value: React.ReactNode;
}) {
  return (
    <div>
      <dt className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500">
        {label}
      </dt>
      <dd className="mt-1.5 font-display text-base text-ink-900">{value}</dd>
    </div>
  );
}

/**
 * Formate un horodatage ISO en libellé lisible — pas de code ISO,
 * pas de timestamp Unix. Le contexte hôtelier parle en « 14:32 »,
 * pas en « 2026-08-09T14:32:18Z ».
 */
function formatDate(iso: string): string {
  try {
    const d = new Date(iso);
    return d.toLocaleString("fr-FR", {
      day: "2-digit",
      month: "short",
      year: "numeric",
    });
  } catch {
    return iso;
  }
}

const STATUS_VARIANT: Record<
  "active" | "trialing" | "suspended" | "canceled" | "expired",
  "neutral" | "success" | "warning" | "danger" | "info"
> = {
  active: "success",
  trialing: "info",
  suspended: "warning",
  canceled: "danger",
  expired: "neutral",
};