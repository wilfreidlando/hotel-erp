"use client";

import { useParams } from "next/navigation";
import Link from "next/link";
import {
  ArrowLeft,
  Building2,
  BedDouble,
  Star,
  Users,
} from "lucide-react";
import {
  Badge,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  PageSpinner,
  PageError,
  StatCard,
} from "@/presentation/primitives";
import { usePlatformEstablishment } from "@/features/platform/use-platform";
import {
  formatDate,
  formatPercent,
  formatQuantity,
} from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { PlatformEstablishmentDetail } from "@hotel-erp/domain-types";

const STATUS_VARIANT = {
  active: "success",
  pending_validation: "warning",
  draft: "muted",
  paused: "warning",
  archived: "muted",
  rejected: "danger",
} as const;

const STATUS_LABEL = {
  active: "Actif",
  pending_validation: "En attente de validation",
  draft: "Brouillon",
  paused: "En pause",
  archived: "Archivé",
  rejected: "Rejeté",
} as const;

const SUB_STATUS_VARIANT = {
  active: "success",
  trialing: "info",
  past_due: "warning",
  suspended: "danger",
  cancelled: "muted",
} as const;

const SUB_STATUS_LABEL = {
  active: "Actif",
  trialing: "Essai",
  past_due: "Paiement en retard",
  suspended: "Suspendu",
  cancelled: "Annulé",
} as const;

/**
 * Vue plateforme détaillée d'un établissement client — `/platform/tenants/[id]`.
 *
 * L'éditeur SaaS peut inspecter n'importe quel établissement de
 * n'importe quel groupe. Affiche :
 *  - Header (identité + statut validation + lien vers le groupe parent)
 *  - Métriques d'usage (chambres, occupation, utilisateurs actifs)
 *  - Abonnement hérité du groupe
 */
export default function PlatformEstablishmentDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params.id;
  const { data, isLoading, error } = usePlatformEstablishment(id);
  const est = (data?.data as unknown as PlatformEstablishmentDetail | null) ?? null;

  if (isLoading) {
    return <PageSpinner label="Chargement de l'établissement…" />;
  }
  if (error) {
    return <PageError kind="load" description={friendlyApiMessage(error)} />;
  }
  if (!est) {
    return (
      <PageError
        kind="empty"
        title="Établissement introuvable"
        description="Aucun établissement ne correspond à cet identifiant."
      />
    );
  }

  const sub = est.current_subscription;
  const subVariant = sub
    ? SUB_STATUS_VARIANT[sub.status as keyof typeof SUB_STATUS_VARIANT] ?? "muted"
    : null;
  const statusVariant = STATUS_VARIANT[est.status as keyof typeof STATUS_VARIANT] ?? "muted";

  return (
    <div className="space-y-8">
      <Link
        href="/platform/tenants"
        className="inline-flex items-center gap-1 text-sm text-ink-500 hover:text-ink-900"
      >
        <ArrowLeft className="h-4 w-4" /> Retour aux établissements
      </Link>

      {/* ─── Header ─────────────────────────────────────────────── */}
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-3">
            <h1 className="font-display text-3xl font-medium tracking-tight text-ink-900">
              {est.name}
            </h1>
            <Badge variant={statusVariant}>
              {STATUS_LABEL[est.status as keyof typeof STATUS_LABEL] ?? est.status}
            </Badge>
            {est.star_rating !== null && (
              <span className="flex items-center gap-1 text-sm text-gold-700">
                {Array.from({ length: est.star_rating }).map((_, i) => (
                  <Star key={i} className="h-4 w-4 fill-current" />
                ))}
              </span>
            )}
          </div>
          <p className="mt-1 text-sm text-ink-500">
            <Link
              href={est.group_id ? `/platform/groups/${est.group_id}` : "/platform/groups"}
              className="text-gold-700 hover:underline"
            >
              {est.group_name ?? "—"}
            </Link>
            {est.country_code && <> · {est.country_code}</>}
            {est.category && <> · {est.category}</>}
          </p>
          {est.validated_at && (
            <p className="mt-1 font-mono text-xs text-ink-400">
              Validé le {formatDate(est.validated_at)}
            </p>
          )}
        </div>
      </div>

      {/* ─── Métriques d'usage ────────────────────────────────── */}
      <section className="grid grid-cols-2 gap-4 md:grid-cols-4">
        <StatCard
          label="Chambres"
          value={formatQuantity(est.metrics.rooms_total)}
          icon={<BedDouble className="h-4 w-4" />}
          hint={
            est.metrics.rooms_total > 0
              ? `${formatQuantity(est.metrics.rooms_vacant_clean)} propres · ${formatQuantity(est.metrics.rooms_blocked)} bloquées`
              : undefined
          }
        />
        <StatCard
          label="Occupation"
          value={formatPercent(est.metrics.occupancy_pct, 0)}
          icon={<Building2 className="h-4 w-4" />}
          hint={`${formatQuantity(est.metrics.rooms_occupied)} chambres occupées`}
        />
        <StatCard
          label="Utilisateurs actifs"
          value={formatQuantity(est.metrics.active_users)}
          icon={<Users className="h-4 w-4" />}
        />
        <StatCard
          label="Devise locale"
          value={est.currency ?? "—"}
          hint={est.timezone ?? undefined}
          icon={<Building2 className="h-4 w-4" />}
        />
      </section>

      {/* ─── Abonnement hérité du groupe ──────────────────────── */}
      <Card>
        <CardHeader>
          <CardTitle>Abonnement</CardTitle>
        </CardHeader>
        <CardContent>
          {sub === null ? (
            <p className="text-sm italic text-ink-400">
              Pas d'abonnement actif pour le groupe parent.
            </p>
          ) : (
            <div className="space-y-2">
              <div className="flex items-center gap-3">
                <p className="font-display text-2xl tabular-nums text-ink-900">
                  {est.plan?.price ?? "—"} {est.plan?.currency ?? ""}
                </p>
                <Badge variant={subVariant ?? "muted"}>
                  {SUB_STATUS_LABEL[sub.status as keyof typeof SUB_STATUS_LABEL] ?? sub.status}
                </Badge>
              </div>
              {est.plan?.name && (
                <p className="text-sm text-ink-700">Plan {est.plan.name}</p>
              )}
              {sub.days_until_renewal !== null && (
                <p className="text-xs text-ink-500">
                  Renouvellement dans {formatQuantity(sub.days_until_renewal)} jour
                  {Math.abs(sub.days_until_renewal) > 1 ? "s" : ""}
                </p>
              )}
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
