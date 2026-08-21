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
  FileText,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Card,
  CardContent,
  Button,
  Badge,
  PageSpinner,
  ConfirmDialog,
  Modal,
  Select,
  Textarea,
} from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { useNetworkStatus } from "@hotel-erp/state";
import { useGroupSubscription } from "@/features/group-subscription/use-group-subscription";
import {
  useChangeGroupPlan,
  useSuspendGroupSubscription,
  useReactivateGroupSubscription,
  useCancelGroupSubscription,
} from "@/features/group-subscription/use-mutations";
import { useSubscriptionPlans } from "@/features/subscription/hooks";
import { useT } from "@/i18n/i18n";

/**
 * /group/subscription — souscription du groupe : consultation et
 * cycle de vie.
 *
 * Surface `(group)` — distincte du portail établissement (cf. ADR-0031).
 *
 * ## Direction visuelle (D-041 + charte skill)
 * - **Palette neutre stricte** — uniquement `ink-*` + `canvas*` pour la
 *   consultation ; les dialogues de confirmation utilisent la palette
 *   standard des primitives (`ConfirmDialog`), cohérente avec le reste
 *   du portail.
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
 * SA-É1 (11 août) a corrigé le câblage de la lecture (C-1, 9 août).
 * GR-É11 (21 août 2026) a câblé les 4 actions de cycle de vie : les
 * routes existaient déjà côté serveur, ce qui manquait était
 * `subscription_id` dans le corps de requête (corrigé dans
 * `packages/api-client/src/modules/group.ts`) et l'écran lui-même.
 * L'état vide reste géré (groupe sans souscription — ne devrait pas
 * arriver, `SignupAction` en crée toujours une, mais un écran ne
 * présume jamais qu'un cas défensif est impossible).
 */
export default function SubscriptionPage() {
  const t = useT();
  const { session, hydrated } = useSessionContext();
  const network = useNetworkStatus();
  const { data, isLoading, error, refetch, isFetching } =
    useGroupSubscription();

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

  // État vide motivé — défensif : `SignupAction` crée toujours une
  // souscription avec le groupe, ce cas ne devrait donc pas survenir
  // en pratique. On le traite quand même plutôt que de présumer.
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

  return (
    <SubscriptionView
      data={data}
      isStale={isFetching}
      onRefresh={() => void refetch()}
    />
  );
}

// ---------------------------------------------------------------------------
// Vue souscription — consultation + actions de cycle de vie.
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

  const [dialog, setDialog] = React.useState<
    "changePlan" | "suspend" | "reactivate" | "cancel" | null
  >(null);
  const closeDialog = () => setDialog(null);

  const plansQuery = useSubscriptionPlans();
  const [selectedPlanId, setSelectedPlanId] = React.useState("");
  const [suspendReason, setSuspendReason] = React.useState("");
  const [cancelReason, setCancelReason] = React.useState("");

  const changePlanMut = useChangeGroupPlan();
  const suspendMut = useSuspendGroupSubscription();
  const reactivateMut = useReactivateGroupSubscription();
  const cancelMut = useCancelGroupSubscription();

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
              label={t("group.subscription.fields.pendingPlan")}
              value={
                data.pending_plan
                  ? `${data.pending_plan.name} — ${
                      data.pending_change_at
                        ? formatDate(data.pending_change_at)
                        : t("group.subscription.fields.notSet")
                    }`
                  : t("group.subscription.fields.notSet")
              }
            />
          </dl>
        </CardContent>
      </Card>

      {/* Actions — câblées sur les 4 routes de cycle de vie (GR-É11) */}
      <Card>
        <CardContent className="space-y-4 px-6 py-6">
          <header>
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.subscription.actions.title")}
            </h2>
            <p className="mt-1 max-w-prose text-sm text-ink-500">
              {t("group.subscription.actions.hint")}
            </p>
          </header>
          <div className="flex flex-wrap gap-2">
            <Button
              variant="outline"
              size="sm"
              onClick={() => setDialog("changePlan")}
              leftIcon={<CreditCard className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.changePlan")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled={data.status === "suspended" || data.status === "cancelled"}
              onClick={() => setDialog("suspend")}
              leftIcon={<Pause className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.suspend")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled={data.status !== "suspended"}
              onClick={() => setDialog("reactivate")}
              leftIcon={<Play className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.reactivate")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled={data.status === "cancelled"}
              onClick={() => setDialog("cancel")}
              leftIcon={<X className="h-3.5 w-3.5" />}
            >
              {t("group.subscription.actions.cancel")}
            </Button>
          </div>
        </CardContent>
      </Card>

      {/* Factures SaaS — écart GR-É11 documenté plutôt que comblé par
          un endpoint inventé : il n'existe aucune route de facturation
          de la souscription éditeur→groupe côté API aujourd'hui
          (`/establishment/billing/invoices` est un objet différent —
          les factures émises par l'hôtel à SES clients). */}
      <Card>
        <CardContent className="flex items-start gap-3 px-6 py-6">
          <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-canvas-subtle text-ink-500 ring-1 ring-ink-200">
            <FileText className="h-4 w-4" />
          </span>
          <div>
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.subscription.invoices.title")}
            </h2>
            <p className="mt-1 max-w-prose text-sm text-ink-500">
              {t("group.subscription.invoices.unavailable")}
            </p>
          </div>
        </CardContent>
      </Card>

      {/* --- Dialogues de cycle de vie ------------------------------ */}

      <ConfirmDialog
        open={dialog === "reactivate"}
        title={t("group.subscription.dialogs.reactivate.title")}
        description={t("group.subscription.dialogs.reactivate.description")}
        confirmLabel={t("group.subscription.dialogs.reactivate.confirm")}
        cancelLabel={t("group.subscription.dialogs.cancelButton")}
        loading={reactivateMut.isPending}
        onClose={closeDialog}
        onConfirm={async () => {
          await reactivateMut.mutateAsync({ subscriptionId: data.id });
          closeDialog();
        }}
      />

      <ConfirmDialog
        open={dialog === "suspend"}
        variant="destructive"
        title={t("group.subscription.dialogs.suspend.title")}
        confirmLabel={t("group.subscription.dialogs.suspend.confirm")}
        cancelLabel={t("group.subscription.dialogs.cancelButton")}
        loading={suspendMut.isPending}
        description={
          <div className="space-y-2">
            <p>{t("group.subscription.dialogs.suspend.description")}</p>
            <Textarea
              value={suspendReason}
              onChange={(e) => setSuspendReason(e.target.value)}
              placeholder={t("group.subscription.dialogs.suspend.reasonPlaceholder")}
              rows={3}
              required
              minLength={4}
            />
          </div>
        }
        onClose={() => {
          closeDialog();
          setSuspendReason("");
        }}
        onConfirm={async () => {
          if (suspendReason.trim().length < 4) return;
          await suspendMut.mutateAsync({
            subscriptionId: data.id,
            reason: suspendReason.trim(),
          });
          setSuspendReason("");
          closeDialog();
        }}
      />

      <ConfirmDialog
        open={dialog === "cancel"}
        variant="destructive"
        title={t("group.subscription.dialogs.cancel.title")}
        confirmLabel={t("group.subscription.dialogs.cancel.confirm")}
        cancelLabel={t("group.subscription.dialogs.cancelButton")}
        loading={cancelMut.isPending}
        description={
          <div className="space-y-2">
            <p>{t("group.subscription.dialogs.cancel.description")}</p>
            <Textarea
              value={cancelReason}
              onChange={(e) => setCancelReason(e.target.value)}
              placeholder={t("group.subscription.dialogs.cancel.reasonPlaceholder")}
              rows={3}
            />
          </div>
        }
        onClose={() => {
          closeDialog();
          setCancelReason("");
        }}
        onConfirm={async () => {
          await cancelMut.mutateAsync({
            subscriptionId: data.id,
            reason: cancelReason.trim() || undefined,
          });
          setCancelReason("");
          closeDialog();
        }}
      />

      {dialog === "changePlan" && (
        <Modal
          open
          size="md"
          title={t("group.subscription.dialogs.changePlan.title")}
          onClose={() => {
            closeDialog();
            setSelectedPlanId("");
          }}
        >
          <div className="space-y-4 px-6 py-4">
            <p className="text-sm text-ink-700">
              {t("group.subscription.dialogs.changePlan.description")}
            </p>
            {plansQuery.isLoading ? (
              <PageSpinner label={t("group.subscription.dialogs.changePlan.loadingPlans")} />
            ) : plansQuery.error || !plansQuery.data ? (
              <p className="text-sm text-ruby-600">
                {t("group.subscription.dialogs.changePlan.plansError")}
              </p>
            ) : (
              <Select
                value={selectedPlanId}
                onChange={(e) => setSelectedPlanId(e.target.value)}
                aria-label={t("group.subscription.dialogs.changePlan.selectLabel")}
              >
                <option value="">
                  {t("group.subscription.dialogs.changePlan.selectPlaceholder")}
                </option>
                {plansQuery.data.data
                  .filter((p) => p.id !== data.plan?.id)
                  .map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name}
                    </option>
                  ))}
              </Select>
            )}
            <div className="flex justify-end gap-2 pt-2">
              <Button
                type="button"
                variant="outline"
                onClick={() => {
                  closeDialog();
                  setSelectedPlanId("");
                }}
                disabled={changePlanMut.isPending}
              >
                {t("group.subscription.dialogs.cancelButton")}
              </Button>
              <Button
                type="button"
                variant="primary"
                disabled={!selectedPlanId}
                isLoading={changePlanMut.isPending}
                onClick={async () => {
                  if (!selectedPlanId) return;
                  await changePlanMut.mutateAsync({
                    subscriptionId: data.id,
                    newPlanId: selectedPlanId,
                  });
                  setSelectedPlanId("");
                  closeDialog();
                }}
              >
                {t("group.subscription.dialogs.changePlan.confirm")}
              </Button>
            </div>
          </div>
        </Modal>
      )}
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
  "active" | "trialing" | "suspended" | "cancelled",
  "neutral" | "success" | "warning" | "danger" | "info"
> = {
  active: "success",
  trialing: "info",
  suspended: "warning",
  cancelled: "danger",
};