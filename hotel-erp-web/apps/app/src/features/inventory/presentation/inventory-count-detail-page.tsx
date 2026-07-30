"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import {
  formatDateTime, formatQuantity, formatCurrency,
  INVENTORY_COUNT_STATUS_LABELS, inventoryCountStatusVariant,
  WAREHOUSE_KIND_LABELS,
} from "@/presentation/formatters";
import { CheckCircle2, ClipboardList, Warehouse } from "lucide-react";
import type { InventoryCount, StockItem, StockWarehouse, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export function InventoryCountDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();

  const count = useQuery<InventoryCount>({
    queryKey: ["inventory-count", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.inventory.getInventoryCount(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  const items = useQuery<PaginatedResult<StockItem>>({
    queryKey: ["stock-items-for-count"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItems({ per_page: 200 } as { establishment_id: UUID });
    },
    enabled: !!session,
  });

  const warehouses = useQuery<PaginatedResult<StockWarehouse>>({
    queryKey: ["warehouses-for-count"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listWarehouses({ per_page: 50 } as { establishment_id: UUID });
    },
    enabled: !!session,
  });

  if (count.isLoading) return <main className="p-8"><p className="text-sm">Chargement…</p></main>;
  if (!count.data) return <main className="p-8"><p className="text-sm italic">Session introuvable.</p></main>;

  const c = count.data;
  const warehouse = warehouses.data?.data?.find((w) => w.id === c.warehouse_id);

  return (
    <main className="mx-auto max-w-5xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Inventaires", href: "/inventory/inventory-counts" },
          { label: c.reference },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Inventaire physique"
        title={c.reference}
        description={`Démarré le ${formatDateTime(c.started_at)}`}
        actions={
          <StatusBadge
            label={INVENTORY_COUNT_STATUS_LABELS[c.status] ?? c.status}
            variant={inventoryCountStatusVariant(c.status)}
            dot
          />
        }
      />

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Entrepôt</p>
            <p className="mt-3 font-medium text-ink-900">{warehouse?.name ?? "—"}</p>
            {warehouse && (
              <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABELS[warehouse.kind]}</p>
            )}
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Articles comptés</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{c.lines.length}</p>
          </CardContent>
        </Card>
        <Card variant={c.total_variance_cost !== "0.00" ? "gold" : "default"}>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Écart total</p>
            <p className={`mt-3 font-display text-2xl ${Number(c.total_variance_cost) === 0 ? "text-ink-900" : Number(c.total_variance_cost) < 0 ? "text-ruby-700" : "text-emerald-700"}`}>
              {formatCurrency(c.total_variance_cost)}
            </p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Lignes de comptage</CardTitle>
          <CardDescription>
            Comparaison entre le stock théorique et le stock physique compté.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={c.lines}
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
                key: "theoretical",
                header: "Théorique",
                align: "right",
                cell: (row) => (
                  <span className="text-sm text-ink-700">{formatQuantity(row.theoretical_qty)}</span>
                ),
              },
              {
                key: "counted",
                header: "Compté",
                align: "right",
                cell: (row) => (
                  <span className="font-medium text-ink-900">{formatQuantity(row.counted_qty)}</span>
                ),
              },
              {
                key: "variance",
                header: "Écart",
                align: "right",
                cell: (row) => {
                  const v = Number(row.variance_qty);
                  return (
                    <span className={`font-medium ${v === 0 ? "text-ink-500" : v < 0 ? "text-ruby-700" : "text-emerald-700"}`}>
                      {v > 0 ? "+" : ""}{formatQuantity(row.variance_qty)}
                    </span>
                  );
                },
              },
              {
                key: "impact",
                header: "Impact",
                align: "right",
                cell: (row) => (
                  <span className={`text-sm ${Number(row.variance_cost) === 0 ? "text-ink-500" : Number(row.variance_cost) < 0 ? "text-ruby-700" : "text-emerald-700"}`}>
                    {formatCurrency(row.variance_cost)}
                  </span>
                ),
              },
            ]}
            emptyState={
              <div className="flex flex-col items-center gap-3 py-8">
                <ClipboardList className="h-8 w-8 text-ink-300" />
                <p className="text-sm italic text-ink-400">
                  Aucune ligne de comptage. Ajoutez les quantités physiques.
                </p>
              </div>
            }
          />
        </CardContent>
      </Card>

      {c.notes && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle>Notes</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{c.notes}</p>
          </CardContent>
        </Card>
      )}
    </main>
  );
}
