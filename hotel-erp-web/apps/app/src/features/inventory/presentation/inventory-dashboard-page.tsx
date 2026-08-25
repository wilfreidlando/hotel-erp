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
  ScrollText, Banknote, Activity, ArrowRight, FolderTree,
  CalendarClock, Hourglass,
} from "lucide-react";
import {
  useInventoryDashboard, useInventoryValuation,
  useStockWarehouses, useItemsNeedingReorder,
  useInventoryCounts, useExpiryStats,
} from "@/features/inventory/hooks";
import { formatCurrency, formatQuantity, formatRelative } from "@/presentation/formatters";
import {
  WAREHOUSE_KIND_LABEL,
  INVENTORY_COUNT_STATUS_LABEL,
  INVENTORY_COUNT_STATUS_VARIANT,
} from "@/presentation/status/status-registry";

export function InventoryDashboardPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const dashboard = useInventoryDashboard(establishmentId);
  const valuation = useInventoryValuation(establishmentId);
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const reorder = useItemsNeedingReorder(establishmentId);
  const counts = useInventoryCounts(establishmentId);
  const expiry = useExpiryStats(establishmentId);

  const pendingCounts = counts.data?.data?.filter((c) =>
    c.status === "IN_PROGRESS" || c.status === "AWAITING_VALIDATION",
  ) ?? [];

  const totalValue = valuation.data ? Number(valuation.data.total_value) : 0;
  const lowStockCount = dashboard.data?.low_stock_count ?? 0;
  const outOfStock = dashboard.data?.out_of_stock_count ?? 0;
  const activeWarehouses = dashboard.data?.active_warehouses_count ?? 0;
  const movementsToday = dashboard.data?.movements_today_count ?? 0;

  return (
    <div className="space-y-8">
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
          <Link href="/inventory/categories">
            <Button variant="outline" size="md">
              <FolderTree className="mr-2 h-4 w-4" />
              Catégories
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
          value={String(dashboard.data?.pending_inventory_counts ?? pendingCounts.length)}
          hint="Sessions de comptage actives"
          icon={<Activity className="h-5 w-5" />}
        />
      </div>

      <div className="mb-8 grid grid-cols-1 gap-4 md:grid-cols-3">
        <StatCard
          label="Lots à périmer (≤ 7j)"
          value={String(expiry.data?.count_expiring_7d ?? 0)}
          hint="Articles périssables qui expirent cette semaine"
          icon={<Hourglass className="h-5 w-5" />}
        />
        <StatCard
          label="Lots à périmer (≤ 30j)"
          value={String(expiry.data?.count_expiring_30d ?? 0)}
          hint="Anticipation pour promotions / dons"
          icon={<CalendarClock className="h-5 w-5" />}
        />
        <StatCard
          label="Lots déjà périmés"
          value={String(expiry.data?.count_expired ?? 0)}
          hint={
            (expiry.data?.value_expired ?? 0) > 0
              ? `Valeur à passer en perte : ${formatCurrency(expiry.data!.value_expired)}`
              : "Aucun lot à déclasser"
          }
          icon={<AlertTriangle className="h-5 w-5" />}
        />
      </div>

      <div className="mb-8 grid grid-cols-1 gap-4 md:grid-cols-3">
        <StatCard
          label="Entrepôts actifs"
          value={String(activeWarehouses)}
          hint="Lieux de stockage configurés"
          icon={<Warehouse className="h-5 w-5" />}
        />
        <StatCard
          label="Mouvements aujourd'hui"
          value={String(movementsToday)}
          hint="Toutes provenances confondues"
          icon={<ArrowRight className="h-5 w-5" />}
        />
        <StatCard
          label="Sessions terminées"
          value={String((counts.data?.data ?? []).filter((c) => c.status === "VALIDATED").length)}
          hint="Inventaires validés"
          icon={<Package className="h-5 w-5" />}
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
          {warehouses.data?.data?.length === 0 && !warehouses.isLoading && (
            <p className="text-sm italic text-ink-400">
              Aucun entrepôt configuré. Les entrepôts sont créés automatiquement à l'activation de l'établissement.
            </p>
          )}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {warehouses.data?.data?.map((wh) => (
              <Link
                key={wh.id}
                href={`/inventory/warehouses/${wh.id}`}
                className="group flex items-center gap-4 rounded-lg border border-ink-100 p-4 transition-all hover:border-gold-500 hover:shadow-soft"
              >
                <div className="rounded-md bg-ink-50 p-2 text-ink-700 transition-colors group-hover:bg-gold-50 group-hover:text-gold-700">
                  <Warehouse className="h-5 w-5" />
                </div>
                <div className="min-w-0 flex-1">
                  <p className="font-medium text-ink-900">{wh.name}</p>
                  <p className="text-xs text-ink-500">
                    {WAREHOUSE_KIND_LABEL[wh.kind] ?? wh.kind}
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

      {/* M34.4 — Péremption prochaine */}
      <ExpiryWidget stats={expiry.data} isLoading={expiry.isLoading} />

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
            {reorder.isLoading ? (
              <p className="text-sm text-ink-500">Chargement…</p>
            ) : (reorder.data?.data ?? []).length === 0 ? (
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
                        label={INVENTORY_COUNT_STATUS_LABEL[count.status] ?? count.status}
                        variant={INVENTORY_COUNT_STATUS_VARIANT[count.status]}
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
    </div>
  );
}

/**
 * M34.4 — Péremption et rappels.
 *
 * Lists the lots and perishable items (with or without lot tracking)
 * expiring within the next 30 days, plus those that have already
 * crossed their expiry date. The list is sorted by urgency (most
 * urgent first) and colour-coded:
 *   - danger (red)   : expired
 *   - warning (amber): ≤ 7 days
 *   - neutral        : ≤ 30 days
 *
 * The widget lives on the inventory dashboard and updates every
 * 60s (the scan itself runs once per day at 03:00).
 */
function ExpiryWidget({
  stats,
  isLoading,
}: {
  stats?: {
    count_per_lot: number;
    count_expiring_7d: number;
    count_expiring_30d: number;
    count_expired: number;
    value_expired: number;
    lots: Array<{
      stock_item_id: string;
      sku: string;
      name: string;
      warehouse_id: string;
      lot_reference: string;
      expiry_date: string;
      quantity_on_hand: string;
      days_remaining: number;
    }>;
  };
  isLoading: boolean;
}) {
  if (isLoading) {
    return (
      <Card className="mb-6">
        <CardContent>
          <p className="text-sm text-ink-500">Chargement des péremptions…</p>
        </CardContent>
      </Card>
    );
  }

  if (!stats) {
    return null;
  }

  const sorted = [...stats.lots].sort((a, b) => a.days_remaining - b.days_remaining);

  const tone = (days: number) => {
    if (days < 0) return "bg-ruby-50 text-ruby-800 border-ruby-200";
    if (days <= 7) return "bg-amber-50 text-amber-800 border-amber-200";
    return "bg-canvas-subtle text-ink-700 border-ink-200";
  };

  return (
    <Card className="mb-6">
      <CardHeader>
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <CardTitle>Péremption prochaine</CardTitle>
            <CardDescription>
              Lots et articles périssables dont la date d'expiration est
              dans les 30 jours, ou déjà dépassée. Le scan quotidien tourne
              à 03:00 heure locale.
            </CardDescription>
          </div>
          {stats.count_expired > 0 && (
            <Badge variant="danger">
              {stats.count_expired} périmé(s)
            </Badge>
          )}
        </div>
      </CardHeader>
      <CardContent>
        {sorted.length === 0 ? (
          <div className="flex items-center gap-2 rounded-md bg-emerald-50 p-4 text-sm text-emerald-700">
            <Dot variant="success" />
            Aucun lot ni article n'arrive à péremption dans les 30 jours.
          </div>
        ) : (
          <ul className="space-y-2">
            {sorted.slice(0, 8).map((lot) => (
              <li
                key={`${lot.stock_item_id}-${lot.warehouse_id}-${lot.lot_reference}`}
                className={`flex items-center justify-between gap-3 rounded-md border px-3 py-2 ${tone(lot.days_remaining)}`}
              >
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-medium">{lot.name}</p>
                  <p className="text-xs opacity-80">
                    <span className="font-mono">{lot.sku}</span>
                    {" · lot "}
                    <span className="font-mono">{lot.lot_reference}</span>
                    {" · qté "}
                    {Number(lot.quantity_on_hand).toFixed(0)}
                  </p>
                </div>
                <div className="text-right text-xs">
                  <p className="font-semibold">
                    {lot.days_remaining < 0
                      ? `Périmé depuis ${Math.abs(lot.days_remaining)}j`
                      : `Expire dans ${lot.days_remaining}j`}
                  </p>
                  <p className="opacity-80">{lot.expiry_date}</p>
                </div>
              </li>
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}