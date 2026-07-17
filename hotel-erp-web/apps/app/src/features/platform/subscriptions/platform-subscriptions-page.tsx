"use client";

import * as React from "react";
import { Receipt, Pause, Play, X } from "lucide-react";
import {
  PageHeader,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  Badge,
  PageSpinner,
  EmptyState,
  useToast,
} from "@/presentation/primitives";
import { useCurrentSubscription } from "@/features/platform/use-platform";
import type { SaasSubscriptionStatus } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<SaasSubscriptionStatus, "success" | "warning" | "danger" | "muted" | "info"> = {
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

export default function PlatformSubscriptionsPage() {
  const { data, isLoading } = useCurrentSubscription();
  const toast = useToast();

  // Mutation hooks (cancel / suspend) — placeholder wiring.
  const onCancel = React.useCallback(() => {
    if (confirm("Annuler l'abonnement ?")) toast.success("Demande envoyée.");
  }, [toast]);
  const onSuspend = React.useCallback(() => {
    if (confirm("Suspendre l'abonnement ?")) toast.success("Demande envoyée.");
  }, [toast]);

  if (isLoading) return <PageSpinner label="Chargement de l'abonnement…" />;

  const sub = data;

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Pilotage"
        title="Abonnement"
        description="État de votre abonnement SaaS Maison Hospitality Suite."
      />

      {sub == null ? (
        <EmptyState
          icon={<Receipt className="h-6 w-6" />}
          title="Aucun abonnement actif"
          description="Souscrivez à un plan pour activer la plateforme."
        />
      ) : (
        <Card>
          <CardHeader className="flex flex-row items-start justify-between">
            <div>
              <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
                Abonnement courant
              </p>
              <CardTitle className="mt-2">Plan {sub.plan?.code ?? "—"}</CardTitle>
              <CardDescription className="mt-1">
                {sub.plan?.name ?? "—"}
              </CardDescription>
            </div>
            <Badge variant={STATUS_VARIANT[sub.status]}>{STATUS_LABEL[sub.status]}</Badge>
          </CardHeader>
          <CardContent>
            <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <Stat label="Période courante" value={sub.current_period_starts_at && sub.current_period_ends_at
                ? `${sub.current_period_starts_at.slice(0, 10)} → ${sub.current_period_ends_at.slice(0, 10)}`
                : "—"} />
              <Stat label="Plan en attente" value={sub.pending_plan_id ? "Oui" : "Non"} />
              <Stat label="Trial jusqu'au" value={sub.trial_ends_at?.slice(0, 10) ?? "—"} />
              <Stat label="Annulé le" value={sub.cancelled_at?.slice(0, 10) ?? "—"} />
            </dl>

            <div className="mt-6 flex flex-wrap gap-2">
              <button
                type="button"
                onClick={onSuspend}
                disabled={sub.status === "suspended" || sub.status === "cancelled"}
                className="inline-flex items-center gap-1.5 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-700 transition-colors hover:bg-canvas-subtle disabled:opacity-50"
              >
                <Pause className="h-3.5 w-3.5" />
                Suspendre
              </button>
              <button
                type="button"
                onClick={onCancel}
                disabled={sub.status === "cancelled"}
                className="inline-flex items-center gap-1.5 rounded-md border border-ruby-200 bg-ruby-50 px-3 py-1.5 text-xs font-medium text-ruby-700 transition-colors hover:bg-ruby-100 disabled:opacity-50"
              >
                <X className="h-3.5 w-3.5" />
                Annuler
              </button>
              <button
                type="button"
                disabled={sub.status !== "suspended"}
                className="inline-flex items-center gap-1.5 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-700 transition-colors hover:bg-canvas-subtle disabled:opacity-50"
              >
                <Play className="h-3.5 w-3.5" />
                Réactiver
              </button>
            </div>
          </CardContent>
        </Card>
      )}
    </div>
  );
}

function Stat({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <dt className="text-xs font-medium uppercase tracking-wider text-ink-400">{label}</dt>
      <dd className="mt-1 font-mono text-sm tabular-nums text-ink-900">{value}</dd>
    </div>
  );
}
