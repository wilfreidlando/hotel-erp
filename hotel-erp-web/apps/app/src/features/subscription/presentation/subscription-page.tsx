"use client";

import * as React from "react";
import Link from "next/link";
import { Sparkles, ShieldCheck, Building2, AlertTriangle } from "lucide-react";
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
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { useCurrentSubscription, useSubscriptionPlans } from "../hooks";
import type { SubscriptionPlan, CurrentSubscription } from "@hotel-erp/domain-types";

const STATUS_LABEL: Record<CurrentSubscription["status"], string> = {
  trialing: "Période d'essai",
  active: "Actif",
  suspended: "Suspendu",
  cancelled: "Résilié",
};

const STATUS_VARIANT: Record<CurrentSubscription["status"], "success" | "warning" | "danger" | "info"> = {
  trialing: "info",
  active: "success",
  suspended: "warning",
  cancelled: "danger",
};

/**
 * Abonnement — vue établissement, lecture seule (Module 7).
 *
 * SA-É1 (D-007, SA-2) — la souscription est celle du GROUPE
 * propriétaire de cet établissement. La gestion (changement de plan,
 * suspension, résiliation) se fait depuis le portail groupe
 * (`/group/subscription`) — cet écran ne fait que consulter.
 */
export function SubscriptionPage() {
  const establishmentId = useEstablishmentId();
  const current = useCurrentSubscription();
  const plans = useSubscriptionPlans();

  if (!establishmentId) {
    return (
      <EmptyState
        icon={<Building2 className="h-6 w-6" />}
        title="Aucun établissement actif"
        description="Sélectionnez un établissement dans le sélecteur en haut pour consulter son abonnement SaaS."
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Pilotage"
        title="Abonnement SaaS"
        description="Plan, période de facturation et statut de l'abonnement de votre groupe. La gestion se fait depuis le portail groupe."
      />

      {current.isLoading ? (
        <PageSpinner label="Chargement de l'abonnement…" />
      ) : current.data == null ? (
        <Card>
          <CardContent className="p-8 text-center">
            <Sparkles className="mx-auto h-10 w-10 text-gold-500" aria-hidden />
            <h3 className="mt-3 font-display text-lg text-ink-900">
              Aucun abonnement consultable
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Adressez-vous au responsable de votre groupe pour connaître l'état de l'abonnement.
            </p>
          </CardContent>
        </Card>
      ) : (
        <Card>
          <CardHeader className="flex flex-row items-start justify-between">
            <div>
              <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
                Abonnement du groupe{current.data.group_name ? ` — ${current.data.group_name}` : ""}
              </p>
              <CardTitle className="mt-2">
                {current.data.plan?.name ?? "Plan non renseigné"}
              </CardTitle>
              {current.data.plan?.description && (
                <CardDescription className="mt-1">
                  {current.data.plan.description}
                </CardDescription>
              )}
            </div>
            <Badge variant={STATUS_VARIANT[current.data.status]}>
              {STATUS_LABEL[current.data.status]}
            </Badge>
          </CardHeader>
          <CardContent>
            <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <Stat
                label="Fin de période"
                value={current.data.current_period_ends_at?.slice(0, 10) ?? "—"}
              />
              <Stat
                label="Fin d'essai"
                value={current.data.trial_ends_at?.slice(0, 10) ?? "—"}
              />
              <Stat
                label="Suspendu le"
                value={current.data.suspended_at?.slice(0, 10) ?? "—"}
              />
              <Stat
                label="Résilié le"
                value={current.data.cancelled_at?.slice(0, 10) ?? "—"}
              />
            </dl>
            <p className="mt-6 text-xs text-ink-500">
              Pour changer de plan, suspendre ou résilier, contactez le responsable de votre
              groupe — ces actions se pilotent depuis{" "}
              <Link href="/group/subscription" className="text-gold-700 hover:underline">
                le portail groupe
              </Link>
              .
            </p>
          </CardContent>
        </Card>
      )}

      <div>
        <h2 className="font-display text-display-sm text-ink-900">Plans disponibles</h2>
        <p className="mt-1 text-sm text-ink-500">
          Catalogue informatif — la souscription se gère au niveau du groupe.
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
          {(plans.data?.data ?? []).map((plan) => (
            <PlanCard
              key={plan.id}
              plan={plan}
              isCurrent={current.data?.plan?.id === plan.id}
            />
          ))}
        </div>
      )}

      <Card>
        <CardContent className="flex items-start gap-3 p-5 text-xs text-ink-500">
          <ShieldCheck className="h-4 w-4 shrink-0 text-gold-600" aria-hidden />
          <p>
            Facture TVA émise à chaque renouvellement. Pour toute question commerciale,
            contactez{" "}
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

function PlanCard({ plan, isCurrent }: { plan: SubscriptionPlan; isCurrent: boolean }) {
  const features = Array.isArray(plan.features) ? plan.features : [];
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
            {Number(plan.price).toFixed(2)} {plan.currency}
          </span>
          <span className="text-sm text-ink-500">
            /{plan.billing_period === "monthly" ? "mois" : "an"}
          </span>
        </div>
        <ul className="mt-4 space-y-1.5 text-sm text-ink-700">
          <li>Jusqu'à {plan.included_establishments} établissement(s)</li>
          <li>{plan.included_users} utilisateurs inclus</li>
          {plan.trial_days > 0 && <li>{plan.trial_days} jours d'essai</li>}
          {features.slice(0, 4).map((f) => (
            <li key={f} className="truncate">{f}</li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}
