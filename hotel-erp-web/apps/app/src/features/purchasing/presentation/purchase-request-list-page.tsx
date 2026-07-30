"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { usePurchaseRequests, useApprovePurchaseRequest } from "@/features/purchasing/hooks";
import {
  formatCurrency, formatDate,
  PURCHASE_REQUEST_STATUS_LABELS, purchaseRequestStatusVariant,
} from "@/presentation/formatters";
import { Plus, ScrollText } from "lucide-react";

export function PurchaseRequestListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const requests = usePurchaseRequests({ establishment_id: establishmentId });
  const approve = useApprovePurchaseRequest();

  const handleApprove = async (id: string) => {
    if (!confirm("Approuver cette demande d'achat ?")) return;
    await approve.mutateAsync(id);
  };

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Demandes" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Demandes d'achat"
        description="Demandes internes avant émission du bon de commande. Chaque demande passe par un circuit de validation."
        actions={
          <Link href="/purchasing/request/new">
            <Button variant="primary">
              <Plus className="mr-2 h-4 w-4" />
              Nouvelle demande
            </Button>
          </Link>
        }
      />

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={requests.data?.data ?? []}
          onRowClick={(row) => {
            window.location.href = `/purchasing/request/${row.id}`;
          }}
          columns={[
            {
              key: "number",
              header: "N° Demande",
              cell: (row) => (
                <span className="font-mono text-sm font-medium text-ink-900">{row.number}</span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={PURCHASE_REQUEST_STATUS_LABELS[row.status] ?? row.status}
                  variant={purchaseRequestStatusVariant(row.status)}
                  dot
                />
              ),
            },
            {
              key: "lines",
              header: "Articles",
              align: "right",
              cell: (row) => (
                <span className="text-sm text-ink-700">{row.lines.length}</span>
              ),
            },
            {
              key: "total",
              header: "Montant estimé",
              align: "right",
              cell: (row) => (
                <span className="font-medium text-ink-900">
                  {formatCurrency(row.total_estimated, row.currency)}
                </span>
              ),
            },
            {
              key: "date",
              header: "Créée le",
              cell: (row) => (
                <span className="text-sm text-ink-700">{formatDate(row.created_at)}</span>
              ),
            },
            {
              key: "actions",
              header: "",
              align: "right",
              cell: (row) =>
                row.status === "PENDING_APPROVAL" ? (
                  <button
                    type="button"
                    onClick={(e) => {
                      e.stopPropagation();
                      handleApprove(row.id);
                    }}
                    className="rounded-md bg-ink-900 px-3 py-1 text-xs font-medium text-gold-500 hover:bg-ink-800"
                  >
                    Approuver
                  </button>
                ) : null,
            },
          ]}
          emptyState={
            <div className="flex flex-col items-center gap-3 py-12">
              <ScrollText className="h-8 w-8 text-ink-300" />
              <p className="font-medium text-ink-900">Aucune demande</p>
              <p className="text-sm text-ink-500">
                Créez votre première demande d'achat pour démarrer un cycle.
              </p>
            </div>
          }
        />
      </Card>
    </main>
  );
}
