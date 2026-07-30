"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, StatusBadge, DataTable,
  PageHeader,
} from "@/presentation/primitives";
import {
  Package, Warehouse, TrendingUp, TrendingDown, Calendar,
  ArrowUpRight, ArrowDownRight, Banknote, AlertTriangle,
} from "lucide-react";
import {
  formatCurrency, formatDate, formatDateTime, formatQuantity,
  STOCK_ITEM_KIND_LABELS, UNIT_LABELS, WAREHOUSE_KIND_LABELS,
  STOCK_MOVEMENT_LABELS,
} from "@/presentation/formatters";
import type {
  StockItem, StockLevel, StockMovement, StockWarehouse,
  PaginatedResult, UUID,
} from "@hotel-erp/domain-types";

export function StockItemDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";

  const item = useQuery<StockItem>({
    queryKey: ["stock-item", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.inventory.getItem(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  const levels = useQuery<PaginatedResult<StockLevel>>({
    queryKey: ["stock-item-levels", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getItemLevels(id);
    },
    enabled: !!session && !!id,
  });

  const movements = useQuery<PaginatedResult<StockMovement>>({
    queryKey: ["stock-item-movements", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getItemMovements(id);
    },
    enabled: !!session && !!id,
  });

  const warehouses = useQuery<PaginatedResult<StockWarehouse>>({
    queryKey: ["stock-warehouses", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listWarehouses({ establishment_id: establishmentId });
    },
    enabled: !!session,
  });

  if (item.isLoading) {
    return (
      <main className="mx-auto max-w-7xl p-8">
        <p className="text-sm text-ink-500">Chargement…</p>
      </main>
    );
  }

  if (!item.data) {
    return (
      <main className="mx-auto max-w-7xl p-8">
        <Card>
          <CardContent>
            <p className="text-sm italic text-ink-500">Article introuvable.</p>
          </CardContent>
        </Card>
      </main>
    );
  }

  const it = item.data;
  const defaultWh = warehouses.data?.data?.find((w) => w.id === it.default_warehouse_id);
  const totalQty = (levels.data?.data ?? []).reduce((sum, l) => sum + Number(l.quantity_on_hand), 0);
  const totalValue = (levels.data?.data ?? []).reduce(
    (sum, l) => sum + Number(l.quantity_on_hand) * Number(l.average_cost),
    0,
  );
  const minStock = Number(it.min_stock);
  const inLowStock = totalQty <= minStock && totalQty > 0;
  const outOfStock = totalQty <= 0;

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Articles", href: "/inventory/items" },
          { label: it.name },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker={STOCK_ITEM_KIND_LABELS[it.kind] ?? it.kind}
        title={it.name}
        description={it.description ?? `Réf. ${it.sku}`}
        actions={
          <Link href="/inventory/items">
            <Button variant="outline">Tous les articles</Button>
          </Link>
        }
      />

      {/* Alerte */}
      {outOfStock && (
        <Card className="mb-6 border-l-4 border-l-ruby-500 bg-ruby-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <AlertTriangle className="h-5 w-5 text-ruby-700" />
              <div>
                <p className="font-medium text-ruby-900">Rupture de stock</p>
                <p className="text-sm text-ruby-700">
                  Cet article est en rupture. Pensez à le réapprovisionner dans {defaultWh?.name ?? "votre entrepôt principal"}.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}
      {!outOfStock && inLowStock && (
        <Card className="mb-6 border-l-4 border-l-amber-500 bg-amber-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <AlertTriangle className="h-5 w-5 text-amber-700" />
              <div>
                <p className="font-medium text-amber-900">Stock sous le seuil</p>
                <p className="text-sm text-amber-700">
                  Quantité actuelle : {formatQuantity(totalQty, UNIT_LABELS[it.unit])}.
                  Seuil minimum : {formatQuantity(it.min_stock, UNIT_LABELS[it.unit])}.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {/* KPIs */}
      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Stock total
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {formatQuantity(totalQty, UNIT_LABELS[it.unit])}
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Valeur stock
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {formatCurrency(totalValue)}
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Coût unitaire
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {formatCurrency(it.cost_price)}
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Prix de vente
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
              {it.sale_price ? formatCurrency(it.sale_price) : "—"}
            </p>
          </CardContent>
        </Card>
      </div>

      {/* Détails */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle>Niveau par emplacement</CardTitle>
            <CardDescription>
              Quantité disponible dans chaque entrepôt.
            </CardDescription>
          </CardHeader>
          <CardContent>
            {levels.data?.data?.length === 0 && (
              <p className="text-sm italic text-ink-400">
                Cet article n'est stocké dans aucun entrepôt.
              </p>
            )}
            <ul className="divide-y divide-ink-100">
              {levels.data?.data?.map((level) => {
                const wh = warehouses.data?.data?.find((w) => w.id === level.warehouse_id);
                const qty = Number(level.quantity_on_hand);
                return (
                  <li key={level.id} className="flex items-center justify-between py-3">
                    <div className="flex items-center gap-3">
                      <div className="rounded-md bg-canvas-subtle p-2">
                        <Warehouse className="h-4 w-4 text-ink-700" />
                      </div>
                      <div>
                        <p className="font-medium text-ink-900">{wh?.name ?? "Entrepôt"}</p>
                        <p className="text-xs text-ink-500">
                          {wh && WAREHOUSE_KIND_LABELS[wh.kind]}
                        </p>
                      </div>
                    </div>
                    <div className="text-right">
                      <p className="font-medium text-ink-900">
                        {formatQuantity(qty, UNIT_LABELS[it.unit])}
                      </p>
                      <p className="text-xs text-ink-500">
                        Coût moyen {formatCurrency(level.average_cost, "")}
                      </p>
                    </div>
                  </li>
                );
              })}
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Caractéristiques</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <div className="flex justify-between">
                <dt className="text-ink-500">Référence</dt>
                <dd className="font-mono text-ink-900">{it.sku}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Catégorie</dt>
                <dd className="text-ink-900">{STOCK_ITEM_KIND_LABELS[it.kind]}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Unité</dt>
                <dd className="text-ink-900">{UNIT_LABELS[it.unit]}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Seuil minimum</dt>
                <dd className="text-ink-900">{formatQuantity(it.min_stock, UNIT_LABELS[it.unit])}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Seuil maximum</dt>
                <dd className="text-ink-900">
                  {it.max_stock ? formatQuantity(it.max_stock, UNIT_LABELS[it.unit]) : "—"}
                </dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Méthode de valorisation</dt>
                <dd className="text-ink-900">{it.valuation_method}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Périssable</dt>
                <dd className="text-ink-900">{it.is_perishable ? "Oui" : "Non"}</dd>
              </div>
              {it.barcode && (
                <div className="flex justify-between">
                  <dt className="text-ink-500">Code-barres</dt>
                  <dd className="font-mono text-ink-900">{it.barcode}</dd>
                </div>
              )}
            </dl>
          </CardContent>
        </Card>
      </div>

      {/* Mouvements */}
      <Card className="mt-6">
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Historique des mouvements</CardTitle>
            <CardDescription>
              Toutes les entrées et sorties de stock. Les mouvements proviennent des ventes, réceptions fournisseurs, transferts, ajustements d'inventaire…
            </CardDescription>
          </div>
        </CardHeader>
        <CardContent>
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
                  <Badge variant={Number(row.quantity) > 0 ? "success" : "warning"}>
                    {STOCK_MOVEMENT_LABELS[row.type] ?? row.type}
                  </Badge>
                ),
              },
              {
                key: "warehouse",
                header: "Entrepôt",
                cell: (row) => {
                  const wh = warehouses.data?.data?.find((w) => w.id === row.warehouse_id);
                  return <span className="text-sm text-ink-700">{wh?.name ?? "—"}</span>;
                },
              },
              {
                key: "quantity",
                header: "Quantité",
                align: "right",
                cell: (row) => {
                  const qty = Number(row.quantity);
                  const isIn = qty > 0;
                  return (
                    <span className={`inline-flex items-center gap-1 font-medium ${isIn ? "text-emerald-700" : "text-ruby-700"}`}>
                      {isIn ? <ArrowUpRight className="h-3.5 w-3.5" /> : <ArrowDownRight className="h-3.5 w-3.5" />}
                      {formatQuantity(Math.abs(qty), UNIT_LABELS[it.unit])}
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
              <p className="py-8 text-center text-sm italic text-ink-400">
                Aucun mouvement enregistré pour cet article.
              </p>
            }
          />
        </CardContent>
      </Card>
    </main>
  );
}
