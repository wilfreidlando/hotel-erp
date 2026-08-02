"use client";

/**
 * Reservation detail page — Sprint F3-T4.
 *
 * Tabs:
 *   - Vue d'ensemble: dates, client, status, total
 *   - Folio: mini-récap (solde + 5 dernières lignes) + lien vers page
 *     complète
 *   - Historique: AuditTimeline (audit_logs filtered par reservation_id)
 *   - Paiements: liste des Payment lies au folio de la reservation
 *
 * Sprint F3-T4 — wired up real data (folio recap + payments list).
 * Uses TanStack Query against the folios + billing clients.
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
import { useFolioList, useFolio } from "@/features/folio/hooks";
import { usePaymentList } from "@/features/billing/presentation/use-billing";
import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { RESERVATION_STATUS_LABEL, RESERVATION_STATUS_VARIANT } from "@hotel-erp/domain-types";
import { formatCurrency } from "@/presentation/formatters";

interface Props {
  reservationId: string;
}

export function ReservationDetailPage({ reservationId }: Props) {
  const reservationQuery = useReservation(reservationId);
  const foliosQuery = useFolioList({ reservation_id: reservationId });
  const folio = foliosQuery.data?.data?.[0];
  const folioId = folio?.id;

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
                <Field label="Total" value={formatCurrency(r.total_amount ?? 0, r.currency)} />
                <Field label="Référence" value={r.reference} />
                {r.notes && (
                  <Field label="Notes" value={r.notes} className="sm:col-span-2" />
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

// =====================================================================
// Folio recap (inline on the reservation detail page)
// =====================================================================

function FolioRecap({ folioId }: { folioId: string | undefined }) {
  const folioQuery = useFolio(folioId);

  if (!folioId) {
    return (
      <Card>
        <CardBody>
          <EmptyState
            title="Aucun folio"
            description="Cette réservation n'a pas encore de folio (vérifier qu'elle est CONFIRMED)."
          />
        </CardBody>
      </Card>
    );
  }

  if (folioQuery.isLoading) return <Spinner />;

  const folio = folioQuery.data?.data;
  if (!folio) {
    return (
      <Card>
        <CardBody>
          <EmptyState title="Folio introuvable" />
        </CardBody>
      </Card>
    );
  }

  const balance = folio.balance_cents / 100;

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center justify-between">
          <h3 className="text-base font-semibold">Folio — récapitulatif</h3>
          <Link href={`/reservations/${folio.reservation_id}/folio`}>
            <Button variant="outline">Voir le détail</Button>
          </Link>
        </div>
      </CardHeader>
      <CardBody>
        <div className="grid grid-cols-3 gap-3">
          <StatCard
            label="Solde"
            value={formatCurrency(balance, folio.currency)}
            variant={balance === 0 ? "success" : "warning"}
          />
          <StatCard label="Statut" value={folio.status} />
          <StatCard
            label="Ouvert le"
            value={folio.opened_at ? new Date(folio.opened_at).toLocaleDateString("fr-FR") : "—"}
          />
        </div>
        {folio.lines && folio.lines.length > 0 && (
          <div className="mt-4">
            <h4 className="mb-2 text-sm font-medium text-ink-700">
              Dernières lignes ({Math.min(5, folio.lines.length)})
            </h4>
            <ul className="space-y-1 text-sm">
              {folio.lines.slice(0, 5).map((line) => (
                <li
                  key={line.id}
                  className="flex items-center justify-between border-b border-ink-100 pb-1"
                >
                  <div className="flex items-center gap-2">
                    <Badge variant="info">{line.kind}</Badge>
                    <span className="text-ink-700">{line.description}</span>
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

// =====================================================================
// Payments list (Sprint F3-T4 — finally wired up)
// =====================================================================

function ReservationPayments({ folioId }: { folioId: string | undefined }) {
  const { session } = useSessionContext();
  const paymentsQuery = useQuery({
    queryKey: ["billing", "payments", { folio_id: folioId, per_page: 50 }],
    queryFn: async () => {
      if (!session || !folioId) return { data: [], meta: undefined };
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
            title="Aucun paiement"
            description="Pas de folio associé — les paiements seront visibles dès l'ouverture du folio."
          />
        </CardBody>
      </Card>
    );
  }

  if (paymentsQuery.isLoading) return <Spinner />;

  const items = paymentsQuery.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <h3 className="text-base font-semibold">
          Paiements ({items.length})
        </h3>
      </CardHeader>
      <CardBody>
        {items.length === 0 ? (
          <EmptyState
            title="Aucun paiement"
            description="Aucun paiement enregistré pour le moment."
          />
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-ink-200 text-left text-xs uppercase tracking-wider text-ink-500">
                <th className="py-2">Date</th>
                <th className="py-2">Méthode</th>
                <th className="py-2">Référence</th>
                <th className="py-2 text-right">Montant</th>
                <th className="py-2 text-right">Statut</th>
              </tr>
            </thead>
            <tbody>
              {items.map((p) => (
                <tr key={p.id} className="border-b border-ink-100">
                  <td className="py-2 font-mono text-xs tabular-nums">
                    {new Date(p.received_at).toLocaleDateString("fr-FR")}
                  </td>
                  <td className="py-2">
                    <Badge variant="info">{p.method}</Badge>
                  </td>
                  <td className="py-2 text-xs text-ink-600">
                    {p.provider_reference ?? "—"}
                  </td>
                  <td className="py-2 text-right font-mono text-sm tabular-nums text-ink-900">
                    {formatCurrency(p.amount, p.currency)}
                  </td>
                  <td className="py-2 text-right">
                    <Badge variant={p.status === "POSTED" ? "success" : "warning"}>
                      {p.status}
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
      <dd className="text-sm text-ink-900">{value}</dd>
    </div>
  );
}