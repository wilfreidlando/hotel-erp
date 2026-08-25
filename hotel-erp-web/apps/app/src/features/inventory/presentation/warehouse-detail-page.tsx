"use client";

/**
 * M34 — Warehouse detail page (Lot C).
 *
 * Shows every item currently stocked in this warehouse, with its
 * level, average cost, and quick actions:
 *   - record a movement (entry / exit / adjustment)
 *   - initiate a transfer to another warehouse of the same kind
 *   - jump to the item detail page
 *
 * Why this page exists: before the audit, the warehouse list had
 * no drill-down. An operator had to know which items existed in
 * which warehouse by reading individual item detail pages — the
 * opposite of an inventory workflow. The page also lists the total
 * value of the warehouse's stock (sum of `quantity * average_cost`),
 * which is the per-warehouse breakdown missing from the dashboard.
 */

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, DataTable, PageHeader,
  Input, StatusBadge,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import {
  ArrowLeftRight, Package, Warehouse, Plus, Banknote,
  AlertTriangle, PackagePlus,
} from "lucide-react";
import { formatCurrency, formatQuantity, formatRelative } from "@/presentation/formatters";
import {
  STOCK_ITEM_KIND_LABEL,
  STOCK_ITEM_KIND_VARIANT,
  UNIT_LABEL,
  WAREHOUSE_KIND_LABEL,
} from "@/presentation/status/status-registry";
import {
  useStockWarehouse, useWarehouseStock, useStockItems,
  useRecordStockMovement, useStockWarehouses,
} from "../hooks";
import { StockMovementDialog } from "./stock-movement-dialog";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { StockItem, UUID } from "@hotel-erp/domain-types";

export function WarehouseDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const toast = useToast();

  const warehouse = useStockWarehouse(id);
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const record = useRecordStockMovement();

  const [search, setSearch] = React.useState("");
  const [kindFilter, setKindFilter] = React.useState<string | null>(null);
  const [movementDialog, setMovementDialog] = React.useState(false);
  const [pickedItem, setPickedItem] = React.useState<StockItem | null>(null);
  const [levelsByItem, setLevelsBy] = React.useState<Record<string, {
    quantity_on_hand: string;
    average_cost: string;
  }>>({});

  const itemsQuery = useStockItems({
    establishment_id: establishmentId,
    search: search || undefined,
    kind: (kindFilter ?? undefined) as StockItem["kind"] | undefined,
    per_page: 200,
  });

  // Lot F — fetch each item's level in this warehouse once. The level
  // resource is paginated but each item has at most ~10 levels, so a
  // page of 100 is enough.
  React.useEffect(() => {
    const items = itemsQuery.data?.data ?? [];
    if (items.length === 0) return;
    let cancelled = false;
    const loadLevels = async () => {
      const { createApiClient } = await import("@hotel-erp/auth");
      const api = createApiClient({ session });
      const next: Record<string, { quantity_on_hand: string; average_cost: string }> = {};
      await Promise.all(
        items.map(async (item) => {
          try {
            const res = await api.inventory.getItemLevels(item.id);
            const lvl = res.data.find((l) => l.warehouse_id === id);
            if (lvl) {
              next[item.id] = {
                quantity_on_hand: lvl.quantity_on_hand,
                average_cost: lvl.average_cost,
              };
            }
          } catch {
            /* swallow per-item errors — surface in UI as — */
          }
        }),
      );
      if (!cancelled) setLevelsBy(next);
    };
    void loadLevels();
    return () => {
      cancelled = true;
    };
  }, [itemsQuery.data?.data?.length, id, session]);

  if (warehouse.isLoading) {
    return (
      <div className="space-y-6">
        <p className="text-sm text-ink-500">Chargement…</p>
      </div>
    );
  }

  if (!warehouse.data) {
    return (
      <div className="space-y-6">
        <Card>
          <CardContent>
            <p className="text-sm italic text-ink-500">Entrepôt introuvable.</p>
            <Link href="/inventory/warehouses">
              <Button variant="outline" className="mt-4">Retour à la liste</Button>
            </Link>
          </CardContent>
        </Card>
      </div>
    );
  }

  const wh = warehouse.data;
  const items = itemsQuery.data?.data ?? [];

  // Aggregate metrics — recomputed when levels change.
  let totalQty = 0;
  let totalValue = 0;
  let itemsWithStock = 0;
  let itemsBelowMin = 0;
  let itemsOutOfStock = 0;
  for (const item of items) {
    const lvl = levelsByItem[item.id];
    if (!lvl) continue;
    const qty = Number(lvl.quantity_on_hand);
    if (qty === 0) {
      itemsOutOfStock++;
      continue;
    }
    itemsWithStock++;
    totalQty += qty;
    totalValue += qty * Number(lvl.average_cost);
    if (Number(item.min_stock) > 0 && qty <= Number(item.min_stock)) {
      itemsBelowMin++;
    }
  }

  // Same-kind warehouses for the transfer link.
  const sameKindWarehouses = (warehouses.data?.data ?? []).filter(
    (w) => w.id !== wh.id && w.kind === wh.kind,
  );

  const handleQuickExit = (item: StockItem) => {
    setPickedItem(item);
    setMovementDialog(true);
  };

  return (
    <div className="space-y-6">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Entrepôts", href: "/inventory/warehouses" },
          { label: wh.name },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Entrepôt"
        title={wh.name}
        description={`Code ${wh.code} — ${WAREHOUSE_KIND_LABEL[wh.kind]}`}
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <Button variant="outline" onClick={() => router.push("/inventory/warehouses")}>
              Retour
            </Button>
            <Button
              variant="outline"
              onClick={() => router.push(`/inventory/items/new?warehouse=${wh.id}`)}
            >
              <PackagePlus className="mr-2 h-4 w-4" />
              Nouvel article
            </Button>
            <Button
              variant="outline"
              disabled={sameKindWarehouses.length === 0}
              onClick={() => router.push(`/inventory/transfers/new?warehouse=${wh.id}`)}
            >
              <ArrowLeftRight className="mr-2 h-4 w-4" />
              Transférer
            </Button>
            <Button variant="primary" onClick={() => setMovementDialog(true)}>
              <Plus className="mr-2 h-4 w-4" />
              Enregistrer un mouvement
            </Button>
          </div>
        }
      />

      {!wh.is_active && (
        <Card className="mb-6 border-l-4 border-l-amber-500 bg-amber-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <AlertTriangle className="h-5 w-5 text-amber-700" />
              <div>
                <p className="font-medium text-amber-900">Entrepôt inactif</p>
                <p className="text-sm text-amber-700">
                  Cet entrepôt est désactivé. Les mouvements restent autorisés mais
                  l'entrepôt n'apparaît plus dans les listes par défaut.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Articles en stock
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {itemsWithStock}
            </p>
            <p className="text-xs text-ink-500">
              {itemsOutOfStock} autres à 0
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Quantité totale
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {totalQty.toFixed(0)}
            </p>
            <p className="text-xs text-ink-500">Unités physiques</p>
          </CardContent>
        </Card>
        <Card variant="gold">
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Valeur du stock
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {formatCurrency(totalValue)}
            </p>
            <p className="text-xs text-ink-500">Valorisation au coût moyen</p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Alertes
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {itemsBelowMin}
            </p>
            <p className="text-xs text-ink-500">Articles sous le seuil</p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Articles présents dans cet entrepôt</CardTitle>
          <CardDescription>
            Tous les articles du catalogue. La quantité affichée est calculée à partir
            du dernier mouvement connu pour cet entrepôt.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="mb-4 flex flex-col gap-4 md:flex-row md:items-center">
            <div className="relative flex-1">
              <Input
                placeholder="Rechercher par nom ou SKU"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={() => setKindFilter(null)}
                className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                  kindFilter === null
                    ? "bg-ink-900 text-gold-500"
                    : "bg-canvas-subtle text-ink-700 hover:bg-ink-100"
                }`}
              >
                Toutes
              </button>
              {Object.keys(STOCK_ITEM_KIND_LABEL).map((k) => (
                <button
                  key={k}
                  type="button"
                  onClick={() => setKindFilter(k)}
                  className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                    kindFilter === k
                      ? "bg-ink-900 text-gold-500"
                      : "bg-canvas-subtle text-ink-700 hover:bg-ink-100"
                  }`}
                >
                  {STOCK_ITEM_KIND_LABEL[k as keyof typeof STOCK_ITEM_KIND_LABEL]}
                </button>
              ))}
            </div>
          </div>

          <DataTable
            rowKey={(r) => r.id}
            rows={items}
            onRowClick={(row) => router.push(`/inventory/items/${row.id}`)}
            emptyState={
              <div className="flex flex-col items-center gap-2 py-12 text-ink-400">
                <Package className="h-8 w-8" />
                <p className="text-sm italic">
                  {itemsQuery.isLoading
                    ? "Chargement…"
                    : "Aucun article dans le catalogue. Créez-en un pour le voir ici."}
                </p>
              </div>
            }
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
                  <div>
                    <p className="font-medium text-ink-900">{row.name}</p>
                    <p className="text-xs text-ink-500">
                      {STOCK_ITEM_KIND_LABEL[row.kind]}
                      {row.description && ` · ${row.description}`}
                    </p>
                  </div>
                ),
              },
              {
                key: "kind",
                header: "Catégorie",
                cell: (row) => (
                  <Badge variant={STOCK_ITEM_KIND_VARIANT[row.kind] ?? "muted"}>
                    {STOCK_ITEM_KIND_LABEL[row.kind]}
                  </Badge>
                ),
              },
              {
                key: "stock",
                header: "Quantité",
                align: "right",
                cell: (row) => {
                  const lvl = levelsByItem[row.id];
                  const qty = lvl ? Number(lvl.quantity_on_hand) : 0;
                  const min = Number(row.min_stock);
                  return (
                    <div className="flex flex-col items-end">
                      <span className={`font-medium ${
                        qty <= 0
                          ? "text-ruby-700"
                          : min > 0 && qty <= min
                          ? "text-amber-700"
                          : "text-ink-900"
                      }`}>
                        {formatQuantity(qty, UNIT_LABEL[row.unit])}
                      </span>
                      <span className="text-xs text-ink-500">
                        Coût moyen {lvl ? formatCurrency(lvl.average_cost, "") : "—"}
                      </span>
                    </div>
                  );
                },
              },
              {
                key: "value",
                header: "Valeur",
                align: "right",
                cell: (row) => {
                  const lvl = levelsByItem[row.id];
                  if (!lvl) return <span className="text-ink-400">—</span>;
                  const value = Number(lvl.quantity_on_hand) * Number(lvl.average_cost);
                  return <span className="text-sm font-medium">{formatCurrency(value)}</span>;
                },
              },
              {
                key: "actions",
                header: "Action",
                align: "right",
                cell: (row) => (
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={(e) => {
                      e.stopPropagation();
                      handleQuickExit(row);
                    }}
                  >
                    Mouvement
                  </Button>
                ),
              },
            ]}
          />
        </CardContent>
      </Card>

      <StockMovementDialog
        open={movementDialog}
        onClose={() => {
          setMovementDialog(false);
          setPickedItem(null);
        }}
        stockItemId={pickedItem?.id}
        warehouseId={wh.id}
        onSuccess={() => {
          setLevelsBy({});
        }}
      />
    </div>
  );
}