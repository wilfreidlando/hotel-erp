"use client";

/**
 * Reservation folio page — Sprint F3-T3.
 *
 * Shows the folio aggregate (charges, payments, balance) for a single
 * reservation. Used by:
 *   - The front desk after check-in to confirm room charges posted.
 *   - The back-office before check-out to settle the outstanding balance.
 *
 * Endpoints consumed (via FoliosClient):
 *   GET /folios?reservation_id=X
 *   GET /folios/{id}
 *   GET /folios/{id}/lines
 *   POST /folios/{id}/charges   (manual charge posting)
 *   POST /folios/{id}/payments  (record a payment)
 *   POST /folios/{id}/close     (close when balance_cents = 0)
 */

import * as React from "react";
import {
  Card,
  CardHeader,
  CardBody,
  StatCard,
  Badge,
  DataTable,
  Spinner,
  Button,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
} from "@/presentation/primitives";
import { PageHeader } from "@/presentation/primitives/page-header";
import { EmptyState } from "@/presentation/primitives/empty-state";
import { useFolioList, useFolio, useFolioLines, useCloseFolio } from "@/features/folio/hooks";
import { PostChargeDialog } from "./post-charge-dialog";
import { PaymentDialog as FolioPaymentDialog } from "@/features/check-in/presentation/payment-dialog";
import { FolioTypeSelector } from "./folio-type-selector";
import { AuditTimeline } from "@/features/audit/presentation/audit-timeline";
import {
  availableFolioActions,
  FOLIO_STATUS_LABEL,
  FOLIO_LINE_KIND_LABEL,
  type FolioStatus,
} from "@/features/folio/domain/folio";
import { useReservation } from "@/features/reservations/presentation/use-reservations";
import type { FolioLine, UUID } from "@hotel-erp/domain-types";
import { FOLIO_TYPE_LABEL } from "@hotel-erp/domain-types";
import {
  RESERVATION_STATUS_LABEL,
} from "@/features/reservations/domain/reservation";
import { formatCurrency } from "@/presentation/formatters";

interface Props {
  reservationId: UUID;
}

export function ReservationFolioPage({ reservationId }: Props) {
  const foliosQuery = useFolioList({ reservation_id: reservationId });
  const reservationQuery = useReservation(reservationId);

  const folios = foliosQuery.data?.data ?? [];
  const folio = folios[0];
  const folioId = folio?.id;

  return (
    <div className="space-y-6 p-6">
      <PageHeader
        title="Compte client"
        breadcrumbs={[
          { label: "Réservations", href: "/reservations" },
          {
            label: reservationQuery.data?.reference ?? "Réservation",
            href: `/reservations/${reservationId}`,
          },
          { label: "Compte client" },
        ]}
      />

      {foliosQuery.isLoading ? (
        <Spinner />
      ) : !folio ? (
        <EmptyState
          title="Aucun compte client"
          description="Cette réservation n'a pas encore de compte client. Vérifiez qu'elle est confirmée."
        />
      ) : (
        <FolioDetail folioId={folio.id} reservationId={reservationId} folioStatus={folio.status} />
      )}

      {reservationQuery.data && (
        <p className="text-xs text-ink-500">
          Réservation {reservationQuery.data.reference} · statut{" "}
          {RESERVATION_STATUS_LABEL[reservationQuery.data.status] ??
            reservationQuery.data.status}
        </p>
      )}
    </div>
  );
}

function FolioDetail({
  folioId,
  reservationId,
  folioStatus,
}: {
  folioId: UUID;
  reservationId: UUID;
  folioStatus: FolioStatus;
}) {
  const folioQuery = useFolio(folioId);
  const linesQuery = useFolioLines(folioId);
  const closeFolio = useCloseFolio();

  // F5-T5 — sheet state for the 3 dialogs.
  const [chargeDialogOpen, setChargeDialogOpen] = React.useState(false);
  const [paymentDialogOpen, setPaymentDialogOpen] = React.useState(false);
  const [folioTypeOpen, setFolioTypeOpen] = React.useState(false);

  const allFolios = useFolioList({ reservation_id: reservationId });

  if (folioQuery.isLoading || linesQuery.isLoading) return <Spinner />;

  const folio = folioQuery.data?.data;
  if (!folio) return null;

  const lines = linesQuery.data?.data ?? [];

  // F5-T5 — state machine mirror: derive all button enablements from
  // a single function. Backend transitions are encoded in
  // FolioStatus on the Laravel side; this UI mirror follows.
  const folioActions = availableFolioActions(folio.status);
  const canClose = folioActions.includes("close");

  return (
    <>
      <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
        <StatCard
          label="Solde"
          value={formatCurrency(folio.balance_cents / 100, folio.currency)}
          variant={folio.balance_cents === 0 ? "success" : "warning"}
        />
        <StatCard
          label="Statut"
          value={FOLIO_STATUS_LABEL[folio.status] ?? folio.status}
          variant={folio.status === "OPEN" ? "info" : "default"}
        />
        <StatCard label="Ouvert le" value={new Date(folio.opened_at).toLocaleDateString("fr-FR")} />
        <StatCard
          label="Fermé le"
          value={folio.closed_at ? new Date(folio.closed_at).toLocaleDateString("fr-FR") : "—"}
        />
      </div>

      <Tabs defaultValue="lines">
        <TabsList>
          <TabsTrigger value="lines">Lignes ({lines.length})</TabsTrigger>
          <TabsTrigger value="payments">Paiements</TabsTrigger>
          <TabsTrigger value="folios">Folios</TabsTrigger>
          <TabsTrigger value="audit">Historique</TabsTrigger>
        </TabsList>

        <TabsContent value="lines">
          <Card>
            <CardHeader>
              <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="text-base font-semibold">Lignes du folio</h3>
                <div className="flex flex-wrap gap-2">
                  {folioActions.includes("postCharge") && (
                    <Button
                      variant="outline"
                      onClick={() => setChargeDialogOpen(true)}
                    >
                      + Poster une charge
                    </Button>
                  )}
                  {folioActions.includes("recordPayment") && (
                    <Button
                      variant="outline"
                      onClick={() => setPaymentDialogOpen(true)}
                    >
                      + Enregistrer un paiement
                    </Button>
                  )}
                  {canClose && (
                    <Button
                      variant="primary"
                      disabled={closeFolio.isPending || folio.balance_cents !== 0}
                      onClick={() => closeFolio.mutate(folioId)}
                    >
                      Clôturer le folio
                    </Button>
                  )}
                </div>
              </div>
            </CardHeader>
            <CardBody>
              {lines.length === 0 ? (
                <EmptyState title="Aucune ligne" />
              ) : (
                <DataTable<FolioLine>
                  rowKey={(line) => line.id}
                  rows={lines}
                  columns={[
                    {
                      key: "source",
                      header: "Type",
                      cell: (line) => (
                        <Badge variant="info">{FOLIO_LINE_KIND_LABEL[line.kind] ?? line.kind}</Badge>
                      ),
                    },
                    { key: "description", header: "Description", cell: (line) => line.description },
                    {
                      key: "quantity",
                      header: "Qté",
                      align: "right",
                      cell: (line) => line.quantity.toString(),
                    },
                    {
                      key: "unit_price",
                      header: "P.U.",
                      align: "right",
                      cell: (line) => formatCurrency(line.unit_price_cents / 100, folio.currency),
                    },
                    {
                      key: "total",
                      header: "Total",
                      align: "right",
                      cell: (line) => formatCurrency(line.total_cents / 100, folio.currency),
                    },
                    {
                      key: "occurred_at",
                      header: "Date",
                      cell: (line) =>
                        line.occurred_at
                          ? new Date(line.occurred_at).toLocaleDateString("fr-FR")
                          : "—",
                    },
                  ]}
                />
              )}
            </CardBody>
          </Card>
        </TabsContent>

        <TabsContent value="payments">
          <Card>
            <CardBody>
              <EmptyState
                title="Paiements"
                description="Voir l'onglet Paiements de la réservation."
              />
            </CardBody>
          </Card>
        </TabsContent>

        <TabsContent value="folios">
          <Card>
            <CardHeader>
              <div className="flex items-center justify-between">
                <h3 className="text-base font-semibold">
                  Folios liés ({allFolios.data?.data.length ?? 0})
                </h3>
                <Button
                  variant="outline"
                  onClick={() => setFolioTypeOpen(true)}
                >
                  + Ouvrir un folio supplémentaire
                </Button>
              </div>
            </CardHeader>
            <CardBody>
              {(allFolios.data?.data ?? []).length === 0 ? (
                <EmptyState title="Aucun folio" />
              ) : (
                <ul className="space-y-2">
                  {(allFolios.data?.data ?? []).map((f) => (
                    <li
                      key={f.id}
                      className="flex items-center justify-between rounded-md border border-ink-200 bg-canvas px-3 py-2"
                    >
                      <div className="flex items-center gap-2">
                        <Badge variant="info">
                          {FOLIO_TYPE_LABEL[f.folio_type] ?? f.folio_type}
                        </Badge>
                        <span className="text-xs text-ink-500">
                          {FOLIO_STATUS_LABEL[f.status] ?? f.status}
                        </span>
                      </div>
                      <span className="text-sm tabular-nums text-ink-900">
                        {formatCurrency(f.balance_cents / 100, f.currency)}
                      </span>
                    </li>
                  ))}
                </ul>
              )}
            </CardBody>
          </Card>
        </TabsContent>

        <TabsContent value="audit">
          <AuditTimeline entity="folio" entityId={folioId} />
        </TabsContent>
      </Tabs>

      {/* F5-T5 — manual operations driven by state machine mirror */}
      {chargeDialogOpen && (
        <PostChargeDialog
          folioId={folioId}
          open={chargeDialogOpen}
          onClose={() => setChargeDialogOpen(false)}
        />
      )}
      {paymentDialogOpen && (
        <FolioPaymentDialog
          folioId={folioId}
          onClose={() => setPaymentDialogOpen(false)}
        />
      )}
      {/* M3 — multi-folios */}
      {folioTypeOpen && reservationId && (
        <FolioTypeSelector
          reservationId={reservationId}
          open={folioTypeOpen}
          onClose={() => setFolioTypeOpen(false)}
        />
      )}
    </>
  );
}