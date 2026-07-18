"use client";

import * as React from "react";
import Link from "next/link";
import {
  Receipt,
  Sparkles,
  Check,
  Pause,
  Play,
  X,
  ShieldCheck,
  CreditCard,
  Building2,
  ArrowRight,
  AlertTriangle,
} from "lucide-react";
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
  Button,
  useToast,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import {
  useCurrentSubscription,
  useSubscriptionPlans,
  useSubscribe,
  useChangePlan,
  useCancelSubscription,
} from "../hooks";
import type { SubscriptionPlan, CurrentSubscription } from "@hotel-erp/domain-types";

const STATUS_LABEL: Record<CurrentSubscription["status"], string> = {
  trialing: "Période d'essai",
  active: "Actif",
  past_due: "Paiement en retard",
  paused: "En pause",
  canceled: "Annulé",
  expired: "Expiré",
};

const STATUS_VARIANT: Record<CurrentSubscription["status"], "success" | "warning" | "danger" | "muted" | "info"> = {
  trialing: "info",
  active: "success",
  past_due: "warning",
  paused: "muted",
  canceled: "danger",
  expired: "muted",
};

/**
 * Per-tenant subscription page (Module 7 — owner view).
 *
 * Shows:
 *   - The current subscription card (plan, period, status, CTAs).
 *   - The plan catalog with one-click subscribe / change.
 *
 * Owners can manage their establishment's SaaS subscription from
 * here. The platform-admin console lives at `/platform/subscriptions`
 * and operates cross-tenant.
 */
export function SubscriptionPage() {
  const establishmentId = useEstablishmentId();
  const current = useCurrentSubscription();
  const plans = useSubscriptionPlans();
  const subscribe = useSubscribe();
  const changePlan = useChangePlan();
  const cancelSub = useCancelSubscription();
  const toast = useToast();

  if (!establishmentId) {
    return (
      <EmptyState
        icon={<Building2 className="h-6 w-6" />}
        title="Aucun établissement actif"
        description="Sélectionnez un établissement dans le sélecteur en haut pour gérer son abonnement SaaS."
      />
    );
  }

  const onSubscribe = (plan: SubscriptionPlan) => {
    subscribe.mutate({
      plan_id: plan.id,
      trial: plan.trial_days > 0,
    });
  };

  const onChange = (plan: SubscriptionPlan) => {
    if (current.data && current.data.plan.id === plan.id) return;
    if (confirm(`Changer pour le plan ${plan.name} ?`)) {
      changePlan.mutate({ plan_id: plan.id });
    }
  };

  const onCancel = () => {
    if (current.data == null) return;
    if (!confirm("Annuler l'abonnement à la fin de la période en cours ?")) return;
    cancelSub.mutate({ at_period_end: true });
  };

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Pilotage"
        title="Abonnement SaaS"
        description="Plan, période de facturation et statut de votre abonnement Maison Hospitality Suite."
      />

      {/* Current subscription card -------------------------------- */}
      {current.isLoading ? (
        <PageSpinner label="Chargement de votre abonnement…" />
      ) : current.data == null ? (
        <Card>
          <CardContent className="p-8 text-center">
            <Sparkles className="mx-auto h-10 w-10 text-gold-500" aria-hidden />
            <h3 className="mt-3 font-display text-lg text-ink-900">
              Aucun abonnement actif
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Choisissez un plan ci-dessous pour activer la plateforme.
            </p>
          </CardContent>
        </Card>
      ) : (
        <Card>
          <CardHeader className="flex flex-row items-start justify-between">
            <div>
              <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
                Abonnement courant
              </p>
              <CardTitle className="mt-2">
                Plan {current.data.plan.code}
              </CardTitle>
              <CardDescription className="mt-1">
                {current.data.plan.name}
              </CardDescription>
            </div>
            <Badge variant={STATUS_VARIANT[current.data.status]}>
              {STATUS_LABEL[current.data.status]}
            </Badge>
          </CardHeader>
          <CardContent>
            <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <Stat
                label="Période"
                value={`${current.data.current_period_start.slice(0, 10)} → ${current.data.current_period_end.slice(0, 10)}`}
              />
              <Stat
                label="Trial jusqu'au"
                value={current.data.trial_ends_at?.slice(0, 10) ?? "—"}
              />
              <Stat
                label="Annulation à la fin de période"
                value={current.data.cancel_at_period_end ? "Oui" : "Non"}
              />
              <Stat
                label="Annulé le"
                value={current.data.canceled_at?.slice(0, 10) ?? "—"}
              />
            </dl>

            <div className="mt-6 flex flex-wrap gap-2">
              <Button
                variant="outline"
                size="sm"
                disabled={
                  current.data.status === "canceled" ||
                  current.data.status === "expired"
                }
                onClick={onCancel}
              >
                <X className="mr-1.5 h-3.5 w-3.5" aria-hidden />
                Annuler à la fin de la période
              </Button>
            </div>
          </CardContent>
        </Card>
      )}

      {/* Plan catalog ---------------------------------------------- */}
      <div>
        <h2 className="font-display text-display-sm text-ink-900">Plans disponibles</h2>
        <p className="mt-1 text-sm text-ink-500">
          Comparez les plans et changez quand votre établissement grandit.
        </p>
      </div>

      {plans.isLoading ? (
        <PageSpinner label="Chargement des plans…" />
      ) : plans.error ? (
        <Card>
          <CardContent className="flex items-start gap-2 p-6 text-sm text-ruby-700">
            <AlertTriangle className="h-4 w-4 shrink-0" aria-hidden />
            <span>Impossible de charger les plans : {String(plans.error)}</span>
          </CardContent>
        </Card>
      ) : (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
          {(plans.data?.data ?? []).map((plan) => {
            const isCurrent = current.data?.plan.id === plan.id;
            return (
              <PlanCard
                key={plan.id}
                plan={plan}
                isCurrent={isCurrent}
                isPending={subscribe.isPending || changePlan.isPending}
                onSelect={() =>
                  isCurrent ? undefined : current.data ? onChange(plan) : onSubscribe(plan)
                }
              />
            );
          })}
        </div>
      )}

      <Card>
        <CardContent className="flex items-start gap-3 p-5 text-xs text-ink-500">
          <ShieldCheck className="h-4 w-4 shrink-0 text-gold-600" aria-hidden />
          <p>
            Paiement sécurisé via Stripe. Facture TVA émise à chaque renouvellement.
            Pour toute question commerciale, contactez{" "}
            <Link href="mailto:billing@hotel-erp.local" className="text-gold-700 hover:underline">
              billing@hotel-erp.local
            </Link>
            .
          </p>
        </CardContent>
      </Card>
    </div>
  );
}

function Stat({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <dt className="text-xs font-medium uppercase tracking-wider text-ink-400">
        {label}
      </dt>
      <dd className="mt-1 font-mono text-sm tabular-nums text-ink-900">{value}</dd>
    </div>
  );
}

function PlanCard({
  plan,
  isCurrent,
  isPending,
  onSelect,
}: {
  plan: SubscriptionPlan;
  isCurrent: boolean;
  isPending: boolean;
  onSelect: () => void;
}) {
  const features = Array.isArray(plan.features)
    ? (plan.features as string[])
    : [];
  return (
    <Card>
      <CardHeader>
        <div className="flex items-start justify-between">
          <div>
            <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
              {plan.code}
            </p>
            <CardTitle className="mt-2">{plan.name}</CardTitle>
          </div>
          {isCurrent && <Badge variant="success">Actuel</Badge>}
        </div>
        <CardDescription>{plan.description ?? "—"}</CardDescription>
      </CardHeader>
      <CardContent>
        <div className="flex items-baseline gap-1">
          <span className="font-display text-display-md text-ink-900">
            {(plan.price_cents / 100).toFixed(2)} {plan.currency}
          </span>
          <span className="text-sm text-ink-500">
            /{plan.interval === "monthly" ? "mois" : "an"}
          </span>
        </div>
        <ul className="mt-4 space-y-1.5 text-sm text-ink-700">
          <li className="flex items-center gap-2">
            <Check className="h-3.5 w-3.5 text-gold-600" aria-hidden />
            Jusqu'à {plan.max_rooms_per_establishment} chambres / hôtel
          </li>
          <li className="flex items-center gap-2">
            <Check className="h-3.5 w-3.5 text-gold-600" aria-hidden />
            {plan.max_users} utilisateurs inclus
          </li>
          {plan.trial_days > 0 && (
            <li className="flex items-center gap-2">
              <Check className="h-3.5 w-3.5 text-gold-600" aria-hidden />
              {plan.trial_days} jours d'essai
            </li>
          )}
          {features.slice(0, 4).map((f) => (
            <li key={f} className="flex items-center gap-2">
              <Check className="h-3.5 w-3.5 text-gold-600" aria-hidden />
              <span className="truncate">{f}</span>
            </li>
          ))}
        </ul>
        <div className="mt-6">
          {isCurrent ? (
            <Button variant="outline" size="sm" fullWidth disabled>
              <Check className="mr-1.5 h-3.5 w-3.5" aria-hidden />
              Plan actuel
            </Button>
          ) : (
            <Button
              variant="gold"
              size="sm"
              fullWidth
              onClick={onSelect}
              isLoading={isPending}
              rightIcon={<ArrowRight className="h-3.5 w-3.5" />}
            >
              {plan.code === "starter" ? "Démarrer" : "Choisir ce plan"}
            </Button>
          )}
        </div>
      </CardContent>
    </Card>
  );
}
