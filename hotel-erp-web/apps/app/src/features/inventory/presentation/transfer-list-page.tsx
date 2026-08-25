"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, Breadcrumbs, PageHeader, Button, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { Plus } from "lucide-react";
import { useStockTransfers } from "@/features/inventory/hooks";
import { formatDate } from "@/presentation/formatters";
import {
  STOCK_TRANSFER_STATUS_LABEL,
  STOCK_TRANSFER_STATUS_VARIANT,
  WAREHOUSE_KIND_LABEL,
} from "@/presentation/status/status-registry";
import { useStockWarehouses } from "../hooks";

export function TransferListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const router = useRouter();
  const transfers = useStockTransfers(establishmentId);
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });

  return (
    <div className="space-y-6">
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
            <Button variant="primary">
              <Plus className="mr-2 h-4 w-4" />
              Nouveau transfert
            </Button>
          </Link>
        }
      />

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={transfers.data?.data ?? []}
          onRowClick={(row) => {
            router.push(`/inventory/transfers/${row.id}`);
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
                const wh = warehouses.data?.data?.find((w) => w.id === row.source_warehouse_id);
                return (
                  <div>
                    <p className="text-sm text-ink-700">{wh?.name ?? row.source_warehouse_id.slice(0, 8)}</p>
                    {wh && (
                      <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[wh.kind]}</p>
                    )}
                  </div>
                );
              },
            },
            {
              key: "target",
              header: "Vers",
              cell: (row) => {
                const wh = warehouses.data?.data?.find((w) => w.id === row.target_warehouse_id);
                return (
                  <div>
                    <p className="text-sm text-ink-700">{wh?.name ?? row.target_warehouse_id.slice(0, 8)}</p>
                    {wh && (
                      <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[wh.kind]}</p>
                    )}
                  </div>
                );
              },
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={STOCK_TRANSFER_STATUS_LABEL[row.status] ?? row.status}
                  variant={STOCK_TRANSFER_STATUS_VARIANT[row.status]}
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
                <Button variant="primary" size="sm">
                  Démarrer un transfert
                </Button>
              </Link>
            </div>
          }
        />
      </Card>
    </div>
  );
}