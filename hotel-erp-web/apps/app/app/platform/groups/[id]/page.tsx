"use client";

import { useParams } from "next/navigation";
import Link from "next/link";
import {
  ArrowLeft,
  Building2,
  CalendarClock,
  CreditCard,
  Mail,
  Ticket,
  Users,
} from "lucide-react";
import {
  Badge,
  Button,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  PageSpinner,
  PageError,
  StatCard,
} from "@/presentation/primitives";
import { usePlatformGroup } from "@/features/platform/use-platform";
import {
  formatCurrency,
  formatDate,
  formatPercent,
  formatQuantity,
  formatRelative,
} from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { PlatformGroupDetail } from "@hotel-erp/domain-types";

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

const GROUP_STATUS_VARIANT = {
  active: "success",
  suspended: "warning",
  archived: "muted",
} as const;

const INVOICE_STATUS_VARIANT = {
  pending: "warning",
  paid: "success",
  overdue: "danger",
  void: "muted",
} as const;

const INVOICE_STATUS_LABEL = {
  pending: "En attente",
  paid: "Payée",
  overdue: "En retard",
  void: "Annulée",
} as const;

/**
 * Vue plateforme détaillée d'un groupe client — `/platform/groups/[id]`.
 *
 * 4 sections principales :
 *  1. Header (identité + statut abonnement + actions)
 *  2. Métriques agrégées (établissements, users, chambres, CA 30j)
 *  3. Établissements du groupe (cards avec lien détail)
 *  4. Membres périmètre groupe (rôle, date d'adhésion)
 *  5. Factures SaaS récentes (10 dernières)
 *
 * Toute la donnée vient d'un seul GET `/platform/groups/{id}` côté
 * backend (cf. `PlatformGroupDetailResource`), donc un seul round-trip
 * pour la page complète.
 */
export default function PlatformGroupDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params.id;
  const { data, isLoading, error } = usePlatformGroup(id);
  const group = (data?.data as unknown as PlatformGroupDetail | null) ?? null;

  if (isLoading) {
    return <PageSpinner label="Chargement du groupe…" />;
  }
  if (error) {
    return <PageError kind="load" description={friendlyApiMessage(error)} />;
  }
  if (!group) {
    return (
      <PageError
        kind="empty"
        title="Groupe introuvable"
        description="Aucun groupe ne correspond à cet identifiant. Il a peut-être été supprimé ou n'existe pas encore."
      />
    );
  }

  const sub = group.current_subscription;
  const subStatusVariant = sub
    ? SUB_STATUS_VARIANT[sub.status as keyof typeof SUB_STATUS_VARIANT] ?? "muted"
    : null;

  return (
    <div className="space-y-8">
      <Link
        href="/platform/groups"
        className="inline-flex items-center gap-1 text-sm text-ink-500 hover:text-ink-900"
      >
        <ArrowLeft className="h-4 w-4" /> Retour aux groupes
      </Link>

      {/* ─── Header ─────────────────────────────────────────────── */}
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-3">
            <h1 className="font-display text-3xl font-medium tracking-tight text-ink-900">
              {group.name}
            </h1>
            <Badge variant={GROUP_STATUS_VARIANT[group.status] ?? "muted"}>
              {group.status}
            </Badge>
          </div>
          {group.legal_name && (
            <p className="mt-1 text-sm text-ink-500">{group.legal_name}</p>
          )}
          <p className="mt-2 font-mono text-xs text-ink-400">
            {group.country_code ?? "—"} · créé le {formatDate(group.created_at)}
          </p>
        </div>

        {sub && (
          <div className="rounded-lg border border-ink-200 bg-canvas p-4">
            <div className="flex items-center gap-2">
              <CreditCard className="h-4 w-4 text-gold-700" />
              <span className="text-xs font-medium uppercase tracking-wider text-ink-500">
                Abonnement
              </span>
            </div>
            <p className="mt-2 font-display text-2xl tabular-nums text-ink-900">
              {formatCurrency(
                Number(sub.plan?.price ?? sub.mrr ?? 0),
                sub.plan?.currency ?? "XAF",
              )}
            </p>
            <p className="mt-1 text-xs text-ink-500">
              {sub.plan?.name ?? "—"} ·{" "}
              <Badge variant={subStatusVariant ?? "muted"}>
                {SUB_STATUS_LABEL[sub.status as keyof typeof SUB_STATUS_LABEL] ?? sub.status}
              </Badge>
            </p>
            {sub.days_until_renewal !== null && (
              <p className="mt-1 flex items-center gap-1 text-xs text-ink-500">
                <CalendarClock className="h-3 w-3" />
                Renouvellement dans {formatQuantity(sub.days_until_renewal ?? 0)} jour
                {Math.abs(sub.days_until_renewal ?? 0) > 1 ? "s" : ""}
              </p>
            )}
          </div>
        )}
      </div>

      {/* ─── Métriques agrégées ────────────────────────────────── */}
      <section className="grid grid-cols-2 gap-4 md:grid-cols-4">
        <StatCard
          label="Établissements"
          value={String(group.metrics.establishments_count)}
          icon={<Building2 className="h-4 w-4" />}
        />
        <StatCard
          label="Utilisateurs"
          value={String(group.metrics.users_count)}
          icon={<Users className="h-4 w-4" />}
        />
        <StatCard
          label="Tickets ouverts"
          value={String(group.metrics.open_support_tickets)}
          icon={<Ticket className="h-4 w-4" />}
          hint={
            group.metrics.open_support_tickets > 0
              ? "À traiter par l'équipe plateforme"
              : undefined
          }
        />
        <StatCard
          label="CA 30j"
          value={formatCurrency(
            Number(group.metrics.revenue_last_30d ?? 0),
            "XAF",
          )}
          hint={formatPercent(0, 1)}
          icon={<CreditCard className="h-4 w-4" />}
        />
      </section>

      {/* ─── Établissements ───────────────────────────────────── */}
      <Card>
        <CardHeader>
          <div className="flex items-center justify-between">
            <CardTitle>Établissements ({group.establishments.length})</CardTitle>
            <Link
              href={`/platform/tenants?group_id=${group.id}`}
              className="text-xs font-medium text-gold-700 hover:text-gold-800"
            >
              Voir tous →
            </Link>
          </div>
        </CardHeader>
        <CardContent>
          {group.establishments.length === 0 ? (
            <p className="py-4 text-sm italic text-ink-400">
              Aucun établissement rattaché à ce groupe.
            </p>
          ) : (
            <ul className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
              {group.establishments.map((e) => (
                <li key={e.id}>
                  <Link
                    href={`/platform/tenants/${e.id}`}
                    className="block rounded-md border border-ink-200 p-3 transition-colors hover:border-gold-300 hover:bg-canvas-subtle"
                  >
                    <p className="font-medium text-ink-900">{e.name}</p>
                    <p className="mt-0.5 font-mono text-[10px] text-ink-500">
                      {e.country_code ?? "—"} · {formatQuantity(e.rooms_count)} ch. ·
                      {e.status}
                    </p>
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </CardContent>
      </Card>

      {/* ─── Membres ─────────────────────────────────────────── */}
      <Card>
        <CardHeader>
          <CardTitle>Membres ({group.members.length})</CardTitle>
        </CardHeader>
        <CardContent>
          {group.members.length === 0 ? (
            <p className="py-4 text-sm italic text-ink-400">
              Aucun membre rattaché.
            </p>
          ) : (
            <ul className="divide-y divide-ink-100">
              {group.members.map((m) => (
                <li key={m.user_id} className="flex items-center justify-between py-2">
                  <div className="min-w-0">
                    <p className="text-sm font-medium text-ink-900">{m.name}</p>
                    <p className="font-mono text-xs text-ink-500">{m.email}</p>
                  </div>
                  <div className="flex items-center gap-3">
                    <Badge variant="muted">{m.role_slug}</Badge>
                    <span className="font-mono text-xs text-ink-400">
                      {m.joined_at ? formatRelative(m.joined_at) : "—"}
                    </span>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </CardContent>
      </Card>

      {/* ─── Factures SaaS récentes ────────────────────────────── */}
      <Card>
        <CardHeader>
          <CardTitle>Factures SaaS récentes ({group.recent_invoices.length})</CardTitle>
        </CardHeader>
        <CardContent>
          {group.recent_invoices.length === 0 ? (
            <p className="py-4 text-sm italic text-ink-400">
              Aucune facture émise.
            </p>
          ) : (
            <table className="w-full text-sm">
              <thead className="border-b border-ink-200">
                <tr className="text-left text-xs uppercase tracking-wider text-ink-500">
                  <th className="pb-2">N°</th>
                  <th className="pb-2">Période</th>
                  <th className="pb-2 text-right">Total</th>
                  <th className="pb-2">Statut</th>
                  <th className="pb-2">Émise</th>
                  <th className="pb-2" />
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {group.recent_invoices.map((inv) => (
                  <tr key={inv.id}>
                    <td className="py-2 font-mono text-xs">{inv.number}</td>
                    <td className="py-2 text-xs text-ink-500">
                      {inv.period_start} → {inv.period_end}
                    </td>
                    <td className="py-2 text-right font-mono tabular-nums">
                      {formatCurrency(Number(inv.total), inv.currency)}
                    </td>
                    <td className="py-2">
                      <Badge
                        variant={
                          INVOICE_STATUS_VARIANT[
                            inv.status as keyof typeof INVOICE_STATUS_VARIANT
                          ] ?? "muted"
                        }
                      >
                        {INVOICE_STATUS_LABEL[
                          inv.status as keyof typeof INVOICE_STATUS_LABEL
                        ] ?? inv.status}
                      </Badge>
                    </td>
                    <td className="py-2 text-xs text-ink-500">
                      {inv.issued_at ? formatDate(inv.issued_at) : "—"}
                    </td>
                    <td className="py-2 text-right">
                      <Link
                        href={`/platform/billing/invoices/${inv.id}`}
                        className="text-xs font-medium text-gold-700 hover:text-gold-800"
                      >
                        Détail →
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
