"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { useStockTransfers } from "@/features/inventory/hooks";
import {
  formatDate, formatQuantity,
  WAREHOUSE_KIND_LABELS,
} from "@/presentation/formatters";
import type { UUID } from "@hotel-erp/domain-types";

export function TransferListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const transfers = useStockTransfers(establishmentId);

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Transferts" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Transferts inter-magasins"
        description="Mouvements de stock entre entrepôts. Chaque transfert génère deux écritures : sortie du magasin source + entrée dans le magasin destination."
        actions={
          <Link href="/inventory/transfers/new">
            <button className="rounded-md bg-ink-900 px-4 py-2 text-sm font-medium text-gold-500 transition-colors hover:bg-ink-800">
              Nouveau transfert
            </button>
          </Link>
        }
      />

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={transfers.data?.data ?? []}
          onRowClick={(row) => {
            window.location.href = `/inventory/transfers/${row.id}`;
          }}
          columns={[
            {
              key: "reference",
              header: "Référence",
              cell: (row) => (
                <span className="font-mono text-sm font-medium text-ink-900">{row.reference}</span>
              ),
            },
            {
              key: "source",
              header: "De",
              cell: (row) => {
                const lines = transfers.data?.data?.find((t) => t.id === row.id)?.lines ?? [];
                return (
                  <div>
                    <p className="text-sm text-ink-700">{row.source_warehouse_id.slice(0, 8)}</p>
                    <p className="text-xs text-ink-500">{lines.length} articles</p>
                  </div>
                );
              },
            },
            {
              key: "target",
              header: "Vers",
              cell: (row) => (
                <div>
                  <p className="text-sm text-ink-700">{row.target_warehouse_id.slice(0, 8)}</p>
                </div>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={row.status === "COMPLETED" ? "Effectué" : row.status === "CANCELLED" ? "Annulé" : "En cours"}
                  variant={row.status === "COMPLETED" ? "success" : "muted"}
                  dot
                />
              ),
            },
            {
              key: "date",
              header: "Date",
              cell: (row) => (
                <span className="text-sm text-ink-700">{formatDate(row.requested_at)}</span>
              ),
            },
          ]}
          emptyState={
            <div className="flex flex-col items-center gap-3 py-12">
              <p className="font-medium text-ink-900">Aucun transfert</p>
              <p className="text-sm text-ink-500">
                Les transferts apparaissent ici quand vous déplacez du stock d'un entrepôt à un autre.
              </p>
              <Link href="/inventory/transfers/new">
                <button className="mt-2 rounded-md bg-ink-900 px-4 py-2 text-sm font-medium text-gold-500">
                  Démarrer un transfert
                </button>
              </Link>
            </div>
          }
        />
      </Card>
    </main>
  );
}
