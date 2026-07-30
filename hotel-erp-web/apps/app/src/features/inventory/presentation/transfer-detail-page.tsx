"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import {
  formatDateTime, formatQuantity,
  WAREHOUSE_KIND_LABELS, UNIT_LABELS,
} from "@/presentation/formatters";
import { ArrowLeftRight, ArrowUpRight, ArrowDownRight } from "lucide-react";
import type { StockTransfer, StockItem, StockWarehouse, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export function TransferDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();

  const transfer = useQuery<StockTransfer>({
    queryKey: ["stock-transfer", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.inventory.getTransfer(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  const items = useQuery<PaginatedResult<StockItem>>({
    queryKey: ["stock-items-for-transfer"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItems({ per_page: 200 } as { establishment_id: UUID });
    },
    enabled: !!session,
  });

  const warehouses = useQuery<PaginatedResult<StockWarehouse>>({
    queryKey: ["warehouses-for-transfer"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listWarehouses({ per_page: 50 } as { establishment_id: UUID });
    },
    enabled: !!session,
  });

  if (transfer.isLoading) return <main className="p-8"><p className="text-sm">Chargement…</p></main>;
  if (!transfer.data) return <main className="p-8"><p className="text-sm italic">Transfert introuvable.</p></main>;

  const t = transfer.data;
  const sourceWh = warehouses.data?.data?.find((w) => w.id === t.source_warehouse_id);
  const targetWh = warehouses.data?.data?.find((w) => w.id === t.target_warehouse_id);

  return (
    <main className="mx-auto max-w-5xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Transferts", href: "/inventory/transfers" },
          { label: t.reference },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Transfert inter-magasins"
        title={t.reference}
        description={`Effectué le ${formatDateTime(t.requested_at)}`}
        actions={
          <StatusBadge
            label={t.status === "COMPLETED" ? "Effectué" : t.status === "CANCELLED" ? "Annulé" : "En cours"}
            variant={t.status === "COMPLETED" ? "success" : "muted"}
            dot
          />
        }
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Entrepôts</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-[1fr_auto_1fr]">
            <div className="rounded-md bg-canvas-subtle p-4">
              <p className="text-xs text-ink-500">Source</p>
              <p className="font-medium text-ink-900">{sourceWh?.name ?? "—"}</p>
              {sourceWh && <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABELS[sourceWh.kind]}</p>}
            </div>
            <div className="flex items-center justify-center">
              <ArrowLeftRight className="h-5 w-5 text-ink-400" />
            </div>
            <div className="rounded-md bg-canvas-subtle p-4">
              <p className="text-xs text-ink-500">Destination</p>
              <p className="font-medium text-ink-900">{targetWh?.name ?? "—"}</p>
              {targetWh && <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABELS[targetWh.kind]}</p>}
            </div>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Articles transférés</CardTitle>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={t.lines}
            columns={[
              {
                key: "item",
                header: "Article",
                cell: (row) => {
                  const item = items.data?.data?.find((i) => i.id === row.stock_item_id);
                  return (
                    <Link href={`/inventory/items/${row.stock_item_id}`} className="hover:text-gold-700">
                      <p className="font-medium text-ink-900">{item?.name ?? "Article"}</p>
                      <p className="text-xs text-ink-500">{item?.sku}</p>
                    </Link>
                  );
                },
              },
              {
                key: "qty",
                header: "Quantité",
                align: "right",
                cell: (row) => {
                  const item = items.data?.data?.find((i) => i.id === row.stock_item_id);
                  return (
                    <span className="inline-flex items-center gap-1 font-medium text-ink-900">
                      <ArrowDownRight className="h-3.5 w-3.5 text-ruby-700" />
                      {formatQuantity(row.quantity, UNIT_LABELS[item?.unit ?? "UNIT"])}
                    </span>
                  );
                },
              },
              {
                key: "lot",
                header: "Lot",
                cell: (row) => (
                  <span className="text-xs text-ink-500">{row.lot_reference ?? "—"}</span>
                ),
              },
            ]}
          />
        </CardContent>
      </Card>

      {t.reason && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle>Motif</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{t.reason}</p>
          </CardContent>
        </Card>
      )}
    </main>
  );
}
