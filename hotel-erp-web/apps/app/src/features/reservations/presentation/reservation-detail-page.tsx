"use client";

/**
 * Reservation detail page — Sprint F3-T4.
 *
 * Tabs:
 *   - Vue d'ensemble: dates, client, status, total
 *   - Folio: lien direct vers /reservations/[id]/folio
 *   - Historique: AuditTimeline (audit_logs filtered par reservation_id)
 *   - Paiements: à brancher (Sprint spare)
 */

import * as React from "react";
import Link from "next/link";
import {
  Card,
  CardHeader,
  CardBody,
  StatCard,
  Badge,
  Spinner,
  EmptyState,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Button,
} from "@/presentation/primitives";
import { PageHeader } from "@/presentation/primitives/page-header";
import { useReservation } from "@/features/reservations/presentation/use-reservations";
import { AuditTimeline } from "@/features/audit/presentation/audit-timeline";
import { RESERVATION_STATUS_LABEL, RESERVATION_STATUS_VARIANT } from "@hotel-erp/domain-types";

interface Props {
  reservationId: string;
}

export function ReservationDetailPage({ reservationId }: Props) {
  const reservationQuery = useReservation(reservationId);

  if (reservationQuery.isLoading) return <Spinner />;
  if (!reservationQuery.data) {
    return (
      <EmptyState
        title="Réservation introuvable"
        description="Vérifiez l'identifiant ou les permissions."
      />
    );
  }

  const r = reservationQuery.data;
  const nights = Math.max(
    1,
    Math.round(
      (new Date(r.check_out_date).getTime() - new Date(r.check_in_date).getTime()) /
        (1000 * 60 * 60 * 24),
    ),
  );

  return (
    <div className="space-y-6 p-6">
      <PageHeader
        title={`Réservation ${r.reference}`}
        breadcrumbs={[
          { label: "Réservations", href: "/reservations" },
          { label: r.reference },
        ]}
        actions={
          <Link href={`/reservations/${r.id}/folio`}>
            <Button variant="gold">Voir le folio</Button>
          </Link>
        }
      />

      <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
        <StatCard
          label="Statut"
          value={RESERVATION_STATUS_LABEL[r.status]}
          variant={RESERVATION_STATUS_VARIANT[r.status]}
        />
        <StatCard
          label="Arrivée"
          value={new Date(r.check_in_date).toLocaleDateString("fr-FR")}
        />
        <StatCard
          label="Départ"
          value={new Date(r.check_out_date).toLocaleDateString("fr-FR")}
        />
        <StatCard label="Nuits" value={String(nights)} />
      </div>

      <Tabs defaultValue="overview">
        <TabsList>
          <TabsTrigger value="overview">Vue d'ensemble</TabsTrigger>
          <TabsTrigger value="folio">Folio</TabsTrigger>
          <TabsTrigger value="history">Historique</TabsTrigger>
          <TabsTrigger value="payments">Paiements</TabsTrigger>
        </TabsList>

        <TabsContent value="overview">
          <Card>
            <CardHeader>
              <h3 className="text-base font-semibold">Détails</h3>
            </CardHeader>
            <CardBody>
              <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field label="Client" value={r.guest ? `${r.guest.first_name} ${r.guest.last_name}` : "—"} />
                <Field label="Email" value={r.guest?.email ?? "—"} />
                <Field label="Adultes" value={String(r.adults ?? 1)} />
                <Field label="Enfants" value={String(r.children ?? 0)} />
                <Field label="Total" value={`${r.total_amount ?? 0} ${r.currency}`} />
                <Field label="Référence" value={r.reference} />
                {r.notes && (
                  <Field label="Notes" value={r.notes} className="sm:col-span-2" />
                )}
              </dl>
            </CardBody>
          </Card>
        </TabsContent>

        <TabsContent value="folio">
          <Card>
            <CardBody className="flex flex-col items-center justify-center gap-3 py-12">
              <p className="text-sm text-ink-600">
                Voir le détail des charges et le solde du folio associé à cette réservation.
              </p>
              <Link href={`/reservations/${r.id}/folio`}>
                <Button variant="primary">Ouvrir le folio</Button>
              </Link>
            </CardBody>
          </Card>
        </TabsContent>

        <TabsContent value="history">
          <AuditTimeline entity="reservation" entityId={r.id} />
        </TabsContent>

        <TabsContent value="payments">
          <Card>
            <CardBody>
              <EmptyState
                title="Paiements"
                description="À brancher — Sprint spare (F2-T2 + F3-T7)."
              />
            </CardBody>
          </Card>
        </TabsContent>
      </Tabs>
    </div>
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
      <dd className="text-sm text-ink-900">{value}</dd>
    </div>
  );
}