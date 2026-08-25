"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, DataTable, StatusBadge, Input,
  PageHeader, Dot,
} from "@/presentation/primitives";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { Package, Search, Plus, AlertTriangle, Filter, Archive } from "lucide-react";
import {
  formatCurrency, formatQuantity,
} from "@/presentation/formatters";
import {
  STOCK_ITEM_KIND_LABEL,
  STOCK_ITEM_KIND_VARIANT,
  UNIT_LABEL,
  WAREHOUSE_KIND_LABEL,
} from "@/presentation/status/status-registry";
import { useStockItems, useStockWarehouses } from "../hooks";
import type {
  StockItem, StockLevel, StockWarehouse,
  PaginatedResult, UUID,
} from "@hotel-erp/domain-types";

export function StockItemListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const router = useRouter();

  const [search, setSearch] = React.useState("");
  const [activeKind, setActiveKind] = React.useState<string | null>(null);
  const [activeOnly, setActiveOnly] = React.useState(true);
  const [lowStockOnly, setLowStockOnly] = React.useState(false);

  const items = useStockItems({
    establishment_id: establishmentId,
    search: search || undefined,
    kind: (activeKind ?? undefined) as StockItem["kind"] | undefined,
    is_active: activeOnly ? true : undefined,
    low_stock: lowStockOnly,
    per_page: 200,
  });

  const warehouses = useStockWarehouses({ establishment_id: establishmentId });

  // Lot F — include levels inline so we don't issue N+1 follow-ups.
  const itemIds = (items.data?.data ?? []).map((i) => i.id).join(",");
  const levels = useQuery<Record<string, StockLevel | undefined>>({
    queryKey: ["stock-levels", establishmentId, itemIds],
    queryFn: async () => {
      const client = createApiClient({ session });
      const result: Record<string, StockLevel | undefined> = {};
      const list = items.data?.data ?? [];
      await Promise.all(
        list.map(async (item) => {
          const lvls = await client.inventory.getItemLevels(item.id);
          const def = item.default_warehouse_id
            ? lvls.data.find((l) => l.warehouse_id === item.default_warehouse_id)
            : lvls.data[0];
          result[item.id] = def;
        }),
      );
      return result;
    },
    enabled: !!session && itemIds.length > 0,
    staleTime: 10_000,
  });

  const kindList = Object.keys(STOCK_ITEM_KIND_LABEL);

  return (
    <div className="space-y-6">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Articles" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Catalogue des articles"
        description="Tous les produits suivis en stock. Le seuil minimum déclenche une alerte de réapprovisionnement."
        actions={
          <Link href="/inventory/items/new">
            <Button variant="primary">
              <Plus className="mr-2 h-4 w-4" />
              Nouvel article
            </Button>
          </Link>
        }
      />

      {/* Filtres */}
      <Card className="mb-6">
        <CardContent>
          <div className="flex flex-col gap-4 md:flex-row md:items-center">
            <div className="relative flex-1">
              <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
              <Input
                placeholder="Rechercher par nom, référence ou code-barres"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                className="pl-9"
              />
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <Filter className="h-4 w-4 text-ink-400" />
              <button
                type="button"
                onClick={() => setActiveKind(null)}
                className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                  activeKind === null
                    ? "bg-ink-900 text-gold-500"
                    : "bg-canvas-subtle text-ink-700 hover:bg-ink-100"
                }`}
              >
                Toutes
              </button>
              {kindList.map((kind) => (
                <button
                  key={kind}
                  type="button"
                  onClick={() => setActiveKind(kind)}
                  className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                    activeKind === kind
                      ? "bg-ink-900 text-gold-500"
                      : "bg-canvas-subtle text-ink-700 hover:bg-ink-100"
                  }`}
                >
                  {STOCK_ITEM_KIND_LABEL[kind as keyof typeof STOCK_ITEM_KIND_LABEL] ?? kind}
                </button>
              ))}
            </div>
            <label className="flex cursor-pointer items-center gap-2 text-xs text-ink-700">
              <input
                type="checkbox"
                checked={activeOnly}
                onChange={(e) => setActiveOnly(e.target.checked)}
                className="h-4 w-4 rounded border-ink-200"
              />
              Actifs uniquement
            </label>
            <label className="flex cursor-pointer items-center gap-2 text-xs text-ink-700">
              <input
                type="checkbox"
                checked={lowStockOnly}
                onChange={(e) => setLowStockOnly(e.target.checked)}
                className="h-4 w-4 rounded border-ink-200"
              />
              Sous le seuil
            </label>
          </div>
        </CardContent>
      </Card>

      {/* Légende */}
      <div className="mb-4 flex items-center gap-4 text-xs text-ink-500">
        <span className="flex items-center gap-1">
          <Dot variant="success" /> En stock
        </span>
        <span className="flex items-center gap-1">
          <Dot variant="warning" /> Sous le seuil
        </span>
        <span className="flex items-center gap-1">
          <Dot variant="danger" /> Rupture
        </span>
      </div>

      <DataTable
        rowKey={(r) => r.id}
        rows={items.data?.data ?? []}
        onRowClick={(row) => {
          router.push(`/inventory/items/${row.id}`);
        }}
        columns={[
          {
            key: "sku",
            header: "Référence",
            cell: (row) => (
              <span className="font-mono text-xs text-ink-700">{row.sku}</span>
            ),
          },
          {
            key: "name",
            header: "Article",
            cell: (row) => (
              <div className="flex items-center gap-3">
                <div className="rounded-md bg-canvas-subtle p-1.5">
                  <Package className="h-4 w-4 text-ink-700" />
                </div>
                <div>
                  <p className="font-medium text-ink-900">{row.name}</p>
                  {row.description && (
                    <p className="text-xs text-ink-500">{row.description}</p>
                  )}
                  {!row.is_active && (
                    <span className="mt-1 inline-flex items-center gap-1 text-xs text-ink-400">
                      <Archive className="h-3 w-3" /> Archivé
                    </span>
                  )}
                </div>
              </div>
            ),
          },
          {
            key: "kind",
            header: "Catégorie",
            cell: (row) => (
              <Badge variant={STOCK_ITEM_KIND_VARIANT[row.kind] ?? "muted"}>
                {STOCK_ITEM_KIND_LABEL[row.kind] ?? row.kind}
              </Badge>
            ),
          },
          {
            key: "warehouse",
            header: "Emplacement",
            cell: (row) => {
              const wh = warehouses.data?.data?.find((w) => w.id === row.default_warehouse_id);
              return wh ? (
                <div>
                  <span className="text-sm text-ink-700">{wh.name}</span>
                  <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[wh.kind]}</p>
                </div>
              ) : (
                <span className="text-xs italic text-ink-400">Non assigné</span>
              );
            },
          },
          {
            key: "stock",
            header: "Niveau",
            align: "right",
            cell: (row) => {
              const level = levels.data?.[row.id];
              const onHand = level ? Number(level.quantity_on_hand) : 0;
              const min = Number(row.min_stock);
              const variant: "success" | "warning" | "danger" =
                onHand <= 0 ? "danger" : onHand <= min ? "warning" : "success";
              return (
                <div className="flex items-center justify-end gap-2">
                  <Dot variant={variant} />
                  <span className="font-medium text-ink-900">
                    {formatQuantity(onHand, UNIT_LABEL[row.unit])}
                  </span>
                </div>
              );
            },
          },
          {
            key: "threshold",
            header: "Seuil",
            align: "right",
            cell: (row) => (
              <span className="text-xs text-ink-500">
                {Number(row.min_stock) > 0
                  ? formatQuantity(row.min_stock, UNIT_LABEL[row.unit])
                  : "—"}
              </span>
            ),
          },
          {
            key: "cost",
            header: "Coût",
            align: "right",
            cell: (row) => (
              <span className="text-sm text-ink-700">
                {formatCurrency(row.cost_price)}
              </span>
            ),
          },
        ]}
        emptyState={
          <div className="flex flex-col items-center gap-2 py-8">
            <Package className="h-8 w-8 text-ink-300" />
            <p className="text-sm italic text-ink-400">
              Aucun article ne correspond à votre recherche.
            </p>
          </div>
        }
      />
    </div>
  );
}