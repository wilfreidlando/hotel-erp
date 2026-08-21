"use client";

/**
 * Reservation detail page — Sprint F3-T4 / Sprint 0.5 (UX refonte).
 *
 * Tabs:
 *   - Vue d'ensemble: dates, client, statut, total
 *   - Folio: mini-récap (solde + 5 dernières lignes)
 *   - Historique: AuditTimeline (audit_logs filtrés par reservation_id)
 *   - Paiements: liste des Payment liés au folio
 *
 * Sprint 0.5 — refonte UX :
 *   - Toutes les chaînes passent par le dictionnaire i18n
 *   - Les statuts viennent du référentiel centralisé (`status-registry`)
 *   - Skeleton pendant le chargement (au lieu de Spinner seul)
 *   - EmptyState partout où aucune donnée n'est disponible
 *   - Aucune valeur technique (UUID, ID, "tenant", …) exposée à l'UI
 */

import * as React from "react";
import Link from "next/link";
import {
  Card,
  CardHeader,
  CardBody,
  StatCard,
  Badge,
  EmptyState,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Button,
  Skeleton,
  SkeletonText,
} from "@/presentation/primitives";
import { PageHeader } from "@/presentation/primitives/page-header";
import { useReservation } from "@/features/reservations/presentation/use-reservations";
import { AuditTimeline } from "@/features/audit/presentation/audit-timeline";
import { useFolioList, useFolio } from "@/features/folio/hooks";
import { FOLIO_LINE_KIND_LABEL } from "@/features/folio/domain/folio";
import { usePaymentList } from "@/features/billing/presentation/use-billing";
import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import {
  RESERVATION_STATUS_LABEL,
  RESERVATION_STATUS_VARIANT,
  RESERVATION_CHANNEL_LABEL,
  PAYMENT_STATUS_LABEL,
  PAYMENT_STATUS_VARIANT,
  PAYMENT_MODE_LABEL,
  GUARANTEE_TYPE_LABEL,
  pickLabel,
} from "@/presentation/status/status-registry";
import { formatCurrency } from "@/presentation/formatters";
import { useT } from "@/i18n/i18n";
import type { Payment } from "@hotel-erp/domain-types";

interface Props {
  reservationId: string;
}

export function ReservationDetailPage({ reservationId }: Props) {
  const t = useT();
  const reservationQuery = useReservation(reservationId);
  const foliosQuery = useFolioList({ reservation_id: reservationId });
  const folio = foliosQuery.data?.data?.[0];
  const folioId = folio?.id;

  if (reservationQuery.isLoading) {
    return <ReservationDetailSkeleton />;
  }

  if (!reservationQuery.data) {
    return (
      <EmptyState
        title={t("errors.notFound")}
        description="Cette réservation n'existe pas ou vous n'y avez pas accès."
      />
    );
  }

  const r = reservationQuery.data;
  // `nights` est un champ requis du contrat serveur (jamais recalculé
  // côté écran, cf. règle 6 — calculé par `NightCalculator`, seule
  // classe autorisée à faire ce calcul dans le dépôt).
  const nights = r.nights;

  const guestName = r.guest
    ? `${r.guest.first_name} ${r.guest.last_name}`
    : t("guest.title");

  return (
    <div className="space-y-6 p-6">
      <PageHeader
        kicker={t("reservation.title")}
        title={guestName}
        breadcrumbs={[
          { label: t("reservation.list"), href: "/reservations" },
          { label: r.reference },
        ]}
        actions={
          folioId && (
            <Link href={`/reservations/${r.id}/folio`}>
              <Button variant="gold">{t("folio.title")}</Button>
            </Link>
          )
        }
      />

      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        <StatCard
          label={t("reservation.status." + r.status)}
          value={RESERVATION_STATUS_LABEL[r.status]}
          variant={RESERVATION_STATUS_VARIANT[r.status]}
        />
        <StatCard
          label={t("reservation.arrival")}
          value={new Date(r.check_in_date).toLocaleDateString("fr-FR")}
        />
        <StatCard
          label={t("reservation.departure")}
          value={new Date(r.check_out_date).toLocaleDateString("fr-FR")}
        />
        <StatCard label={t("reservation.nights")} value={String(nights)} />
      </div>

      <Tabs defaultValue="overview">
        <TabsList>
          <TabsTrigger value="overview">{t("reservation.title")}</TabsTrigger>
          <TabsTrigger value="folio">{t("folio.title")}</TabsTrigger>
          <TabsTrigger value="history">{t("common.actions")}</TabsTrigger>
          <TabsTrigger value="payments">{t("payment.status")}</TabsTrigger>
        </TabsList>

        <TabsContent value="overview">
          <Card>
            <CardHeader>
              <h3 className="font-display text-base text-ink-900">
                {t("reservation.title")}
              </h3>
            </CardHeader>
            <CardBody>
              <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Field label={t("guest.title")} value={guestName} />
                <Field label={t("guest.email")} value={r.guest?.email ?? "—"} />
                <Field
                  label={t("reservation.adults")}
                  value={String(r.adults ?? 1)}
                />
                <Field
                  label={t("reservation.children")}
                  value={String(r.children ?? 0)}
                />
                <Field
                  label={t("payment.amount")}
                  value={formatCurrency(r.total_amount ?? 0, r.currency)}
                />
                <Field
                  label={t("reservation.channel." + r.source)}
                  value={RESERVATION_CHANNEL_LABEL[r.source]}
                />
                <Field
                  label={t("reservation.guarantee")}
                  value={
                    r.guarantee_type && r.guarantee_type !== "NONE"
                      ? pickLabel(GUARANTEE_TYPE_LABEL[r.guarantee_type], t)
                      : t("reservation.no_guarantee")
                  }
                />
                {r.guarantee_type && r.guarantee_reference && (
                  <Field
                    label={t("reservation.guarantee_reference")}
                    value={r.guarantee_reference}
                  />
                )}
                {r.notes && (
                  <Field
                    label={t("guest.notes")}
                    value={r.notes}
                    className="sm:col-span-2"
                  />
                )}
              </dl>
            </CardBody>
          </Card>
        </TabsContent>

        <TabsContent value="folio">
          <FolioRecap folioId={folioId} />
        </TabsContent>

        <TabsContent value="history">
          <AuditTimeline entity="reservation" entityId={r.id} />
        </TabsContent>

        <TabsContent value="payments">
          <ReservationPayments folioId={folioId} />
        </TabsContent>
      </Tabs>
    </div>
  );
}

// ============================================================================
// Loading skeleton
// ============================================================================

function ReservationDetailSkeleton() {
  return (
    <div className="space-y-6 p-6">
      <div className="space-y-2">
        <Skeleton variant="text" width="20%" />
        <Skeleton variant="text" width="40%" height="2rem" />
      </div>
      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        {Array.from({ length: 4 }, (_, i) => (
          <Skeleton key={i} variant="block" height="5rem" />
        ))}
      </div>
      <Card>
        <CardBody className="space-y-3">
          <SkeletonText lines={4} />
        </CardBody>
      </Card>
    </div>
  );
}

// ============================================================================
// Folio recap (inline on the reservation detail page)
// ============================================================================

function FolioRecap({ folioId }: { folioId: string | undefined }) {
  const t = useT();
  const folioQuery = useFolio(folioId);

  if (!folioId) {
    return (
      <Card>
        <CardBody>
          <EmptyState
            title={t("folio.title")}
            description="Le folio s'ouvre automatiquement à l'arrivée du client."
          />
        </CardBody>
      </Card>
    );
  }

  if (folioQuery.isLoading) {
    return (
      <Card>
        <CardBody className="space-y-3">
          <SkeletonText lines={3} />
        </CardBody>
      </Card>
    );
  }

  const folio = folioQuery.data?.data;
  if (!folio) {
    return (
      <Card>
        <CardBody>
          <EmptyState title={t("errors.notFound")} />
        </CardBody>
      </Card>
    );
  }

  const balance = folio.balance_cents / 100;
  const isSettled = balance === 0;

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center justify-between">
          <h3 className="font-display text-base text-ink-900">
            {t("folio.title")} — {isSettled ? t("folio.settled") : t("folio.open")}
          </h3>
          <Link href={`/reservations/${folio.reservation_id}/folio`}>
            <Button variant="outline">{t("common.next")}</Button>
          </Link>
        </div>
      </CardHeader>
      <CardBody>
        <div className="grid grid-cols-3 gap-3">
          <StatCard
            label={t("folio.balance")}
            value={formatCurrency(balance, folio.currency)}
            variant={isSettled ? "success" : "warning"}
          />
          <StatCard label={t("folio.title")} value={folio.status} />
          <StatCard
            label={t("folio.open")}
            value={
              folio.opened_at
                ? new Date(folio.opened_at).toLocaleDateString("fr-FR")
                : "—"
            }
          />
        </div>
        {folio.lines && folio.lines.length > 0 && (
          <div className="mt-4">
            <h4 className="mb-2 text-sm font-medium text-ink-700">
              {t("folio.charges")} ({Math.min(5, folio.lines.length)})
            </h4>
            <ul className="space-y-1 text-sm">
              {folio.lines.slice(0, 5).map((line) => (
                <li
                  key={line.id}
                  className="flex items-center justify-between border-b border-ink-100 pb-1"
                >
                  <div className="flex items-center gap-2">
                    <Badge variant="info">{FOLIO_LINE_KIND_LABEL[line.kind] ?? line.kind}</Badge>
                    <span className="text-ink-700">
                      {line.description ?? line.label}
                    </span>
                  </div>
                  <span className="font-mono text-xs tabular-nums text-ink-900">
                    {formatCurrency(line.total_cents / 100, folio.currency)}
                  </span>
                </li>
              ))}
            </ul>
          </div>
        )}
      </CardBody>
    </Card>
  );
}

// ============================================================================
// Payments list
// ============================================================================

function ReservationPayments({ folioId }: { folioId: string | undefined }) {
  const t = useT();
  const { session } = useSessionContext();
  const paymentsQuery = useQuery({
    queryKey: ["billing", "payments", { folio_id: folioId, per_page: 50 }],
    queryFn: async () => {
      if (!session || !folioId) return { data: [] as Payment[] };
      const client = createApiClient({ session });
      return client.billing.listPayments({ folio_id: folioId, per_page: 50 });
    },
    enabled: !!session && !!folioId,
  });

  if (!folioId) {
    return (
      <Card>
        <CardBody>
          <EmptyState
            title={t("billing.payments")}
            description="Les paiements seront visibles dès l'ouverture du folio."
          />
        </CardBody>
      </Card>
    );
  }

  if (paymentsQuery.isLoading) {
    return (
      <Card>
        <CardBody className="space-y-3">
          <SkeletonText lines={3} />
        </CardBody>
      </Card>
    );
  }

  const items = paymentsQuery.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <h3 className="font-display text-base text-ink-900">
          {t("billing.payments")} ({items.length})
        </h3>
      </CardHeader>
      <CardBody>
        {items.length === 0 ? (
          <EmptyState
            title={t("billing.payments")}
            description={t("errors.notFound")}
          />
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-ink-200 text-left text-xs uppercase tracking-wider text-ink-500">
                <th className="py-2">{t("payment.date")}</th>
                <th className="py-2">{t("payment.method")}</th>
                <th className="py-2">{t("payment.reference")}</th>
                <th className="py-2 text-right">{t("payment.amount")}</th>
                <th className="py-2 text-right">{t("payment.status")}</th>
              </tr>
            </thead>
            <tbody>
              {items.map((p) => (
                <tr key={p.id} className="border-b border-ink-100">
                  <td className="py-2 font-mono text-xs tabular-nums">
                    {new Date(p.received_at).toLocaleDateString("fr-FR")}
                  </td>
                  <td className="py-2">
                    <Badge variant="info">
                      {PAYMENT_MODE_LABEL[p.method as keyof typeof PAYMENT_MODE_LABEL] ??
                        p.method}
                    </Badge>
                  </td>
                  <td className="py-2 text-xs text-ink-600">
                    {p.provider_reference ?? "—"}
                  </td>
                  <td className="py-2 text-right font-mono text-sm tabular-nums text-ink-900">
                    {formatCurrency(p.amount, p.currency)}
                  </td>
                  <td className="py-2 text-right">
                    <Badge variant={PAYMENT_STATUS_VARIANT[p.status]}>
                      {PAYMENT_STATUS_LABEL[p.status] ?? p.status}
                    </Badge>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </CardBody>
    </Card>
  );
}

function Field({
  label,
  value,
  className,
}: {
  label: string;
  value: string;
  className?: string;
}) {
  return (
    <div className={className}>
      <dt className="text-xs uppercase tracking-wider text-ink-500">{label}</dt>
      <dd className="mt-0.5 text-sm text-ink-900">{value}</dd>
    </div>
  );
}