"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  StatCard, Button, Badge, Dot, Breadcrumbs, StatusBadge,
} from "@/presentation/primitives";
import {
  Warehouse, Package, PackageOpen, AlertTriangle, TrendingDown,
  ShoppingCart, BookOpen, ArrowDownRight, ArrowUpRight,
  ScrollText, Banknote, Activity,
} from "lucide-react";
import {
  useInventoryDashboard, useInventoryValuation,
  useStockWarehouses, useItemsNeedingReorder,
  useInventoryCounts,
} from "@/features/inventory/hooks";
import {
  formatCurrency, formatQuantity, formatRelative,
  WAREHOUSE_KIND_LABELS,
} from "@/presentation/formatters";

export function InventoryDashboardPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const dashboard = useInventoryDashboard(establishmentId);
  const valuation = useInventoryValuation(establishmentId);
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const reorder = useItemsNeedingReorder(establishmentId);
  const counts = useInventoryCounts(establishmentId);

  const pendingCounts = counts.data?.data?.filter((c) =>
    c.status === "IN_PROGRESS" || c.status === "AWAITING_VALIDATION",
  ) ?? [];

  const totalValue = valuation.data ? Number(valuation.data.total_value) : 0;
  const lowStockCount = dashboard.data?.low_stock_count ?? 0;
  const outOfStock = dashboard.data?.out_of_stock_count ?? 0;

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[{ label: "Stocks" }]}
        className="mb-3"
      />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="mb-2 text-micro uppercase tracking-[0.2em] text-gold-700">
            Module 34
          </p>
          <h1 className="font-display text-display-md text-ink-900">
            Stocks
          </h1>
          <p className="mt-3 max-w-2xl text-sm text-ink-500 leading-relaxed">
            Suivi en temps réel des entrepôts, articles et niveaux d'alerte.
            Cuisine et bar restent séparés pour garantir la cohérence des sorties en service.
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Link href="/inventory/warehouses">
            <Button variant="outline" size="md">
              <Warehouse className="mr-2 h-4 w-4" />
              Entrepôts
            </Button>
          </Link>
          <Link href="/inventory/movements">
            <Button variant="outline" size="md">
              <ScrollText className="mr-2 h-4 w-4" />
              Mouvements
            </Button>
          </Link>
          <Link href="/inventory/inventory-counts/new">
            <Button variant="primary" size="md">
              <PackageOpen className="mr-2 h-4 w-4" />
              Démarrer un inventaire
            </Button>
          </Link>
        </div>
      </header>

      {/* KPI cards */}
      <div className="mb-8 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Valeur du stock"
          value={formatCurrency(totalValue)}
          hint="Valorisation au coût moyen pondéré"
          icon={<Banknote className="h-5 w-5" />}
        />
        <StatCard
          label="Articles sous le seuil"
          value={String(lowStockCount)}
          hint="À réapprovisionner en priorité"
          icon={<TrendingDown className="h-5 w-5" />}
        />
        <StatCard
          label="Ruptures"
          value={String(outOfStock)}
          hint="Articles momentanément indisponibles"
          icon={<AlertTriangle className="h-5 w-5" />}
        />
        <StatCard
          label="Inventaires en cours"
          value={String(pendingCounts.length)}
          hint="Sessions de comptage actives"
          icon={<Activity className="h-5 w-5" />}
        />
      </div>

      {/* Entrepôts */}
      <Card className="mb-6">
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Entrepôts</CardTitle>
            <CardDescription>
              Lieux de stockage physique. Chaque article est rangé dans un entrepôt principal.
            </CardDescription>
          </div>
          <Link href="/inventory/warehouses">
            <Button variant="outline" size="sm">Tout voir</Button>
          </Link>
        </CardHeader>
        <CardContent>
          {warehouses.isLoading && (
            <p className="text-sm text-ink-500">Chargement…</p>
          )}
          {warehouses.data?.data?.length === 0 && (
            <p className="text-sm italic text-ink-400">
              Aucun entrepôt configuré. Créez-en un pour commencer.
            </p>
          )}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {warehouses.data?.data?.map((wh) => (
              <Link
                key={wh.id}
                href={`/inventory/warehouses`}
                className="group flex items-center gap-4 rounded-lg border border-ink-100 p-4 transition-all hover:border-gold-500 hover:shadow-soft"
              >
                <div className="rounded-md bg-ink-50 p-2 text-ink-700 transition-colors group-hover:bg-gold-50 group-hover:text-gold-700">
                  <Warehouse className="h-5 w-5" />
                </div>
                <div className="min-w-0 flex-1">
                  <p className="font-medium text-ink-900">{wh.name}</p>
                  <p className="text-xs text-ink-500">
                    {WAREHOUSE_KIND_LABELS[wh.kind] ?? wh.kind}
                  </p>
                </div>
                {!wh.is_active && (
                  <Badge variant="muted">Inactif</Badge>
                )}
              </Link>
            ))}
          </div>
        </CardContent>
      </Card>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {/* Alertes stock bas */}
        <Card variant="gold">
          <CardHeader className="flex flex-row items-center justify-between">
            <div>
              <CardTitle>À réapprovisionner</CardTitle>
              <CardDescription>
                Articles qui ont atteint leur seuil minimum.
              </CardDescription>
            </div>
            <Link href="/inventory/items?filter=low_stock">
              <Button variant="outline" size="sm">Voir tout</Button>
            </Link>
          </CardHeader>
          <CardContent>
            {reorder.data?.data?.length === 0 ? (
              <div className="flex items-center gap-2 rounded-md bg-emerald-50 p-4 text-sm text-emerald-700">
                <Dot variant="success" />
                Aucun article sous le seuil. Bravo.
              </div>
            ) : (
              <ul className="divide-y divide-ink-100">
                {reorder.data?.data?.slice(0, 6).map((item) => (
                  <li key={item.id}>
                    <Link
                      href={`/inventory/items/${item.id}`}
                      className="flex items-center justify-between gap-4 py-2.5 transition-colors hover:text-gold-700"
                    >
                      <div className="min-w-0">
                        <p className="truncate text-sm font-medium text-ink-900">
                          {item.name}
                        </p>
                        <p className="text-xs text-ink-500">
                          Réf. {item.sku}
                        </p>
                      </div>
                      <div className="text-right text-xs">
                        <p className="text-ink-500">Minimum</p>
                        <p className="font-medium text-amber-700">
                          {formatQuantity(item.min_stock, item.unit)}
                        </p>
                      </div>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </CardContent>
        </Card>

        {/* Inventaires en cours */}
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <div>
              <CardTitle>Inventaires en cours</CardTitle>
              <CardDescription>
                Sessions de comptage physique. La validation par un responsable applique un ajustement de stock.
              </CardDescription>
            </div>
            <Link href="/inventory/inventory-counts">
              <Button variant="outline" size="sm">Voir tout</Button>
            </Link>
          </CardHeader>
          <CardContent>
            {pendingCounts.length === 0 ? (
              <p className="text-sm italic text-ink-400">
                Aucune session de comptage en cours.
              </p>
            ) : (
              <ul className="divide-y divide-ink-100">
                {pendingCounts.map((count) => (
                  <li key={count.id}>
                    <Link
                      href={`/inventory/inventory-counts/${count.id}`}
                      className="flex items-center justify-between gap-4 py-2.5"
                    >
                      <div className="min-w-0">
                        <p className="font-medium text-ink-900">{count.reference}</p>
                        <p className="text-xs text-ink-500">
                          Démarré {formatRelative(count.started_at)}
                        </p>
                      </div>
                      <StatusBadge
                        label={count.status === "IN_PROGRESS" ? "Saisie en cours" : "À valider"}
                        variant={count.status === "IN_PROGRESS" ? "info" : "warning"}
                        dot
                      />
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </CardContent>
        </Card>
      </div>
    </main>
  );
}
