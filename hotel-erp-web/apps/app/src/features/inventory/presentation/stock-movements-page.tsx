"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Badge, Breadcrumbs, DataTable, PageHeader, Select,
} from "@/presentation/primitives";
import {
  ScrollText, ArrowUpRight, ArrowDownRight, Package,
} from "lucide-react";
import {
  useStockMovements, useStockWarehouses,
} from "@/features/inventory/hooks";
import {
  formatDate, formatDateTime, formatQuantity,
} from "@/presentation/formatters";
import {
  STOCK_MOVEMENT_LABEL,
  STOCK_MOVEMENT_VARIANT,
  UNIT_LABEL,
  WAREHOUSE_KIND_LABEL,
  stockMovementVariant,
  stockMovementDirection,
} from "@/presentation/status/status-registry";
import type {
  StockMovement,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Global movement log.
 *
 * Lot F — the previous version of this page issued 1 + N + N
 * requests (`listItems` + one `getItemMovements` per article) which
 * made it unusable beyond a few dozen items. It now uses the global
 * `/establishment/inventory/movements` endpoint that filters and
 * paginates server-side.
 */
export function StockMovementsPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const [warehouseFilter, setWarehouseFilter] = React.useState<string>("");
  const [typeFilter, setTypeFilter] = React.useState<string>("");
  const [direction, setDirection] = React.useState<"all" | "in" | "out">("all");

  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const movements = useStockMovements({
    establishment_id: establishmentId,
    warehouse_id: warehouseFilter || undefined,
    type: typeFilter ? (typeFilter as StockMovement["type"]) : undefined,
    direction: direction === "all" ? undefined : direction,
    per_page: 100,
  });

  return (
    <div className="space-y-6">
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
              <Select
                value={warehouseFilter}
                onChange={(e) => setWarehouseFilter(e.target.value)}
                className="rounded-md border border-ink-200 px-3 py-1.5 text-sm"
              >
                <option value="">Tous</option>
                {warehouses.data?.data?.map((wh) => (
                  <option key={wh.id} value={wh.id}>{wh.name}</option>
                ))}
              </Select>
            </div>
            <div className="flex flex-1 items-center gap-2">
              <span className="text-xs uppercase tracking-[0.15em] text-ink-500">Type</span>
              <Select
                value={typeFilter}
                onChange={(e) => setTypeFilter(e.target.value)}
                className="rounded-md border border-ink-200 px-3 py-1.5 text-sm"
              >
                <option value="">Tous</option>
                {Object.keys(STOCK_MOVEMENT_LABEL).map((t) => (
                  <option key={t} value={t}>{STOCK_MOVEMENT_LABEL[t as keyof typeof STOCK_MOVEMENT_LABEL]}</option>
                ))}
              </Select>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardContent>
          {movements.isLoading ? (
            <p className="py-12 text-center text-sm text-ink-500">Chargement…</p>
          ) : (
            <DataTable
              rowKey={(r) => r.id}
              rows={movements.data?.data ?? []}
              columns={[
                {
                  key: "date",
                  header: "Date",
                  cell: (row) => (
                    <span className="text-sm text-ink-700">{formatDateTime(row.occurred_at)}</span>
                  ),
                },
                {
                  key: "type",
                  header: "Type",
                  cell: (row) => (
                    <Badge variant={STOCK_MOVEMENT_VARIANT[row.type] ?? "muted"}>
                      {STOCK_MOVEMENT_LABEL[row.type] ?? row.type}
                    </Badge>
                  ),
                },
                {
                  key: "warehouse",
                  header: "Entrepôt",
                  cell: (row) => {
                    const wh = warehouses.data?.data?.find((w) => w.id === row.warehouse_id);
                    return (
                      <div>
                        <span className="text-sm text-ink-700">{wh?.name ?? "—"}</span>
                        {wh && (
                          <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[wh.kind]}</p>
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
                    const dir = stockMovementDirection(row.quantity);
                    return (
                      <span className={`inline-flex items-center gap-1 font-medium ${
                        dir === "in" ? "text-emerald-700" : dir === "out" ? "text-ruby-700" : "text-ink-500"
                      }`}>
                        {dir === "in" ? "↑" : dir === "out" ? "↓" : "·"}
                        {formatQuantity(Math.abs(Number(row.quantity)))}
                      </span>
                    );
                  },
                },
                {
                  key: "reason",
                  header: "Origine",
                  cell: (row) => (
                    <span className="text-xs text-ink-500">{row.reason ?? "—"}</span>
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
          )}
        </CardContent>
      </Card>
    </div>
  );
}