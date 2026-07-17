"use client";

import * as React from "react";
import { Receipt, Pause, Play, Filter } from "lucide-react";
import {
  PageHeader,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  DataTable,
  useToast,
} from "@/presentation/primitives";
import {
  usePlatformSubscriptions,
  useSuspendSubscription,
  useReactivateSubscription,
} from "@/features/platform/use-platform";
import type { SaasSubscriptionStatus, SaasSubscription } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<
  SaasSubscriptionStatus,
  "success" | "warning" | "danger" | "muted" | "info"
> = {
  trial: "info",
  active: "success",
  past_due: "warning",
  suspended: "muted",
  cancelled: "danger",
};

const STATUS_LABEL: Record<SaasSubscriptionStatus, string> = {
  trial: "Essai",
  active: "Actif",
  past_due: "Paiement en retard",
  suspended: "Suspendu",
  cancelled: "Annulé",
};

const ALL_STATUSES: SaasSubscriptionStatus[] = [
  "trial",
  "active",
  "past_due",
  "suspended",
  "cancelled",
];

export default function PlatformAllSubscriptionsPage() {
  const [statusFilter, setStatusFilter] = React.useState<SaasSubscriptionStatus | "all">(
    "all",
  );
  const { data, isLoading, error, refetch } = usePlatformSubscriptions({
    status: statusFilter === "all" ? undefined : statusFilter,
  });
  const suspend = useSuspendSubscription();
  const reactivate = useReactivateSubscription();
  const toast = useToast();

  const items: SaasSubscription[] = React.useMemo(() => {
    const raw = (data as { data?: unknown } | undefined)?.data;
    if (Array.isArray(raw)) return raw as SaasSubscription[];
    const wrapped = (raw as { data?: SaasSubscription[] } | undefined)?.data;
    return Array.isArray(wrapped) ? wrapped : [];
  }, [data]);

  const counts = React.useMemo(() => {
    const acc: Record<SaasSubscriptionStatus, number> = {
      trial: 0,
      active: 0,
      past_due: 0,
      suspended: 0,
      cancelled: 0,
    };
    for (const s of items) acc[s.status] = (acc[s.status] ?? 0) + 1;
    return acc;
  }, [items]);

  const handleSuspend = React.useCallback(
    (sub: SaasSubscription) => {
      const reason = window.prompt("Raison de la suspension (audit log) :", "");
      if (reason == null) return;
      suspend.mutate(
        { id: sub.id, reason: reason.trim() || null },
        {
          onSuccess: () => {
            toast.success("Abonnement suspendu.");
            void refetch();
          },
        },
      );
    },
    [suspend, toast, refetch],
  );

  const handleReactivate = React.useCallback(
    (sub: SaasSubscription) => {
      reactivate.mutate(
        { id: sub.id },
        {
          onSuccess: () => {
            toast.success("Abonnement réactivé.");
            void refetch();
          },
        },
      );
    },
    [reactivate, toast, refetch],
  );

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Clients"
        title="Toutes les subscriptions"
        description="Vue cross-tenant de l'ensemble des abonnements SaaS actifs et en essai. Calculée côté backend depuis les tables `subscriptions` + `establishments` + `plans`."
      />

      {error && (
        <Card>
          <CardContent className="py-6 text-sm text-ruby-700">
            Impossible de charger les abonnements : {String(error)}
          </CardContent>
        </Card>
      )}

      <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
        {ALL_STATUSES.map((s) => (
          <button
            key={s}
            type="button"
            onClick={() => setStatusFilter((prev) => (prev === s ? "all" : s))}
            className="rounded-lg border border-ink-100 bg-canvas px-4 py-3 text-left transition-colors hover:border-gold-300"
          >
            <p className="text-[10px] font-medium uppercase tracking-[0.2em] text-ink-400">
              {STATUS_LABEL[s]}
            </p>
            <p className="mt-1 font-display text-2xl text-ink-900">
              {counts[s] ?? 0}
            </p>
          </button>
        ))}
      </div>

      {isLoading ? (
        <PageSpinner label="Chargement des abonnements…" />
      ) : items.length === 0 ? (
        <EmptyState
          icon={<Receipt className="h-6 w-6" />}
          title={
            statusFilter === "all"
              ? "Aucun abonnement"
              : `Aucun abonnement en statut « ${STATUS_LABEL[statusFilter]} »`
          }
          description="Les abonnements apparaîtront ici dès qu'un établissement souscrit à un plan."
          action={
            statusFilter !== "all" ? (
              <button
                type="button"
                onClick={() => setStatusFilter("all")}
                className="text-xs text-gold-700 hover:underline"
              >
                Réinitialiser le filtre
              </button>
            ) : undefined
          }
        />
      ) : (
        <Card>
          <CardContent className="p-0">
            <DataTable<SaasSubscription>
              rows={items}
              rowKey={(s) => s.id}
              columns={[
                {
                  key: "establishment",
                  header: "Établissement",
                  cell: (s) => (
                    <div>
                      <p className="font-medium text-ink-900">
                        {s.establishment_id.slice(0, 8)}…
                      </p>
                      <p className="font-mono text-[10px] text-ink-500">
                        {s.establishment_id}
                      </p>
                    </div>
                  ),
                },
                {
                  key: "plan",
                  header: "Plan",
                  cell: (s) => (
                    <span className="text-sm text-ink-700">
                      {s.plan?.name ?? "—"}
                    </span>
                  ),
                },
                {
                  key: "status",
                  header: "Statut",
                  cell: (s) => (
                    <Badge variant={STATUS_VARIANT[s.status]}>
                      {STATUS_LABEL[s.status]}
                    </Badge>
                  ),
                },
                {
                  key: "period",
                  header: "Période",
                  cell: (s) => (
                    <span className="font-mono text-xs tabular-nums text-ink-700">
                      {s.current_period_starts_at && s.current_period_ends_at
                        ? `${s.current_period_starts_at.slice(0, 10)} → ${s.current_period_ends_at.slice(0, 10)}`
                        : "—"}
                    </span>
                  ),
                },
                {
                  key: "trial",
                  header: "Trial",
                  cell: (s) => (
                    <span className="text-xs text-ink-700">
                      {s.trial_ends_at?.slice(0, 10) ?? "—"}
                    </span>
                  ),
                },
                {
                  key: "actions",
                  header: "",
                  align: "right",
                  cell: (s) => (
                    <div className="flex justify-end gap-1.5">
                      <button
                        type="button"
                        onClick={() => handleSuspend(s)}
                        disabled={
                          s.status === "suspended" || s.status === "cancelled"
                        }
                        title="Suspendre"
                        className="inline-flex items-center gap-1 rounded-md border border-ink-200 bg-canvas px-2 py-1 text-[11px] font-medium text-ink-700 transition-colors hover:bg-canvas-subtle disabled:opacity-40"
                      >
                        <Pause className="h-3 w-3" />
                      </button>
                      <button
                        type="button"
                        onClick={() => handleReactivate(s)}
                        disabled={s.status !== "suspended"}
                        title="Réactiver"
                        className="inline-flex items-center gap-1 rounded-md border border-ink-200 bg-canvas px-2 py-1 text-[11px] font-medium text-ink-700 transition-colors hover:bg-canvas-subtle disabled:opacity-40"
                      >
                        <Play className="h-3 w-3" />
                      </button>
                    </div>
                  ),
                },
              ]}
            />
          </CardContent>
        </Card>
      )}

      {statusFilter !== "all" && (
        <p className="flex items-center gap-2 text-xs text-ink-500">
          <Filter className="h-3 w-3" />
          Filtre actif : {STATUS_LABEL[statusFilter]} —{" "}
          <button
            type="button"
            onClick={() => setStatusFilter("all")}
            className="text-gold-700 hover:underline"
          >
            retirer
          </button>
        </p>
      )}
    </div>
  );
}
