"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Badge, Breadcrumbs, DataTable, PageHeader,
} from "@/presentation/primitives";
import {
  ScrollText, ArrowUpRight, ArrowDownRight, Package,
} from "lucide-react";
import {
  useStockWarehouses,
} from "@/features/inventory/hooks";
import {
  formatDate, formatDateTime, formatQuantity,
  STOCK_MOVEMENT_LABELS, UNIT_LABELS, WAREHOUSE_KIND_LABELS,
} from "@/presentation/formatters";
import type {
  StockItem, StockMovement, StockWarehouse,
  PaginatedResult, UUID,
} from "@hotel-erp/domain-types";

export function StockMovementsPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const [warehouseFilter, setWarehouseFilter] = React.useState<string>("");
  const [direction, setDirection] = React.useState<"all" | "in" | "out">("all");

  const warehouses = useStockWarehouses({ establishment_id: establishmentId });

  // We need to fetch all items then their movements for the global view.
  // This is a simplification — for production with many items, a dedicated
  // GET /inventory/movements should be added to the controller.
  const items = useQuery<PaginatedResult<StockItem>>({
    queryKey: ["stock-items-all", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItems({ establishment_id: establishmentId, per_page: 100 } as { establishment_id: UUID });
    },
    enabled: !!session,
  });

  const movements = useQuery<Array<{ movement: StockMovement; item: StockItem }>>({
    queryKey: ["stock-movements-all", establishmentId, items.data?.data?.length],
    queryFn: async () => {
      const client = createApiClient({ session });
      const list = items.data?.data ?? [];
      const results = await Promise.all(
        list.map(async (item) => {
          const res = await client.inventory.getItemMovements(item.id, { per_page: 50 });
          return res.data.map((m) => ({ movement: m, item }));
        }),
      );
      return results.flat().sort((a, b) =>
        new Date(b.movement.occurred_at).getTime() - new Date(a.movement.occurred_at).getTime(),
      );
    },
    enabled: !!session && !!items.data,
  });

  const filtered = (movements.data ?? []).filter((entry) => {
    const qty = Number(entry.movement.quantity);
    if (warehouseFilter && entry.movement.warehouse_id !== warehouseFilter) return false;
    if (direction === "in" && qty <= 0) return false;
    if (direction === "out" && qty >= 0) return false;
    return true;
  });

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Mouvements" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Mouvements de stock"
        description="Toutes les entrées et sorties enregistrées, toutes provenances confondues (ventes, réceptions, transferts, ajustements)."
      />

      <Card className="mb-6">
        <CardContent>
          <div className="flex flex-col gap-4 md:flex-row md:items-center">
            <div className="flex items-center gap-2">
              <span className="text-xs uppercase tracking-[0.15em] text-ink-500">Sens</span>
              {[
                { key: "all", label: "Tous" },
                { key: "in", label: "Entrées" },
                { key: "out", label: "Sorties" },
              ].map((opt) => (
                <button
                  key={opt.key}
                  type="button"
                  onClick={() => setDirection(opt.key as "all" | "in" | "out")}
                  className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                    direction === opt.key
                      ? "bg-ink-900 text-gold-500"
                      : "bg-canvas-subtle text-ink-700 hover:bg-ink-100"
                  }`}
                >
                  {opt.label}
                </button>
              ))}
            </div>
            <div className="flex flex-1 items-center gap-2">
              <span className="text-xs uppercase tracking-[0.15em] text-ink-500">Entrepôt</span>
              <select
                value={warehouseFilter}
                onChange={(e) => setWarehouseFilter(e.target.value)}
                className="rounded-md border border-ink-200 px-3 py-1.5 text-sm"
              >
                <option value="">Tous</option>
                {warehouses.data?.data?.map((wh) => (
                  <option key={wh.id} value={wh.id}>{wh.name}</option>
                ))}
              </select>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardContent>
          <DataTable
            rowKey={(r) => r.movement.id}
            rows={filtered}
            columns={[
              {
                key: "date",
                header: "Date",
                cell: (row) => (
                  <span className="text-sm text-ink-700">{formatDateTime(row.movement.occurred_at)}</span>
                ),
              },
              {
                key: "type",
                header: "Type",
                cell: (row) => (
                  <Badge variant={Number(row.movement.quantity) > 0 ? "success" : "warning"}>
                    {STOCK_MOVEMENT_LABELS[row.movement.type] ?? row.movement.type}
                  </Badge>
                ),
              },
              {
                key: "item",
                header: "Article",
                cell: (row) => (
                  <Link
                    href={`/inventory/items/${row.item.id}`}
                    className="text-sm font-medium text-ink-900 hover:text-gold-700"
                  >
                    {row.item.name}
                  </Link>
                ),
              },
              {
                key: "warehouse",
                header: "Entrepôt",
                cell: (row) => {
                  const wh = warehouses.data?.data?.find((w) => w.id === row.movement.warehouse_id);
                  return (
                    <div>
                      <span className="text-sm text-ink-700">{wh?.name ?? "—"}</span>
                      {wh && (
                        <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABELS[wh.kind]}</p>
                      )}
                    </div>
                  );
                },
              },
              {
                key: "qty",
                header: "Quantité",
                align: "right",
                cell: (row) => {
                  const q = Number(row.movement.quantity);
                  const isIn = q > 0;
                  return (
                    <span className={`inline-flex items-center gap-1 font-medium ${isIn ? "text-emerald-700" : "text-ruby-700"}`}>
                      {isIn ? <ArrowUpRight className="h-3.5 w-3.5" /> : <ArrowDownRight className="h-3.5 w-3.5" />}
                      {formatQuantity(Math.abs(q), UNIT_LABELS[row.item.unit])}
                    </span>
                  );
                },
              },
              {
                key: "reason",
                header: "Origine",
                cell: (row) => (
                  <span className="text-xs text-ink-500">{row.movement.reason ?? "—"}</span>
                ),
              },
            ]}
            emptyState={
              <div className="flex flex-col items-center gap-2 py-12">
                <ScrollText className="h-8 w-8 text-ink-300" />
                <p className="text-sm italic text-ink-400">
                  Aucun mouvement ne correspond à ces filtres.
                </p>
              </div>
            }
          />
        </CardContent>
      </Card>
    </main>
  );
}
