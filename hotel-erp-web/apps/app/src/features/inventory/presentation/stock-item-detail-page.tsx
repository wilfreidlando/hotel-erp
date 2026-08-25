"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, StatusBadge, DataTable,
  PageHeader, ConfirmDialog, Tooltip,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { StockMovementDialog } from "./stock-movement-dialog";
import {
  Package, Warehouse, Banknote, AlertTriangle, Pencil, Archive,
  ArchiveRestore, ArrowLeftRight, Plus, HelpCircle, Calendar,
  Beaker, FileBox,
} from "lucide-react";
import {
  formatCurrency, formatDateTime, formatQuantity,
} from "@/presentation/formatters";
import {
  STOCK_ITEM_KIND_LABEL,
  STOCK_ITEM_KIND_VARIANT,
  UNIT_LABEL,
  WAREHOUSE_KIND_LABEL,
  STOCK_MOVEMENT_LABEL,
  STOCK_MOVEMENT_VARIANT,
  stockMovementVariant,
} from "@/presentation/status/status-registry";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  useStockItem, useStockItemLevels, useStockItemMovements,
  useStockWarehouses, useArchiveStockItem, useRestoreStockItem,
} from "../hooks";
import { StockItemImages } from "./stock-item-images";
import { ItemLotsCard } from "./item-lots-card";
import type { MediaAttachment, UUID } from "@hotel-erp/domain-types";

const SUBJECT_TYPE = "App\\Domain\\Inventory\\Models\\StockItem";
const PHOTO_KIND = "photo";

export function StockItemDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const toast = useToast();

  const item = useStockItem(id);
  const levels = useStockItemLevels(id);
  const movements = useStockItemMovements(id);
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const archive = useArchiveStockItem();
  const restore = useRestoreStockItem();
  const [movementDialog, setMovementDialog] = React.useState(false);
  const [confirmArchive, setConfirmArchive] = React.useState(false);
  const [confirmRestore, setConfirmRestore] = React.useState(false);

  // Fetch the primary photo to display at the top of the page.
  const primaryPhoto = useQuery<MediaAttachment[]>({
    queryKey: ["media", SUBJECT_TYPE, id, PHOTO_KIND],
    queryFn: async (): Promise<MediaAttachment[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      return client.media.list({
        subject_type: SUBJECT_TYPE,
        subject_id: id,
        kind: PHOTO_KIND,
      });
    },
    enabled: !!session && !!id,
  });

  const primary = primaryPhoto.data?.find((m) => m.is_primary) ?? primaryPhoto.data?.[0] ?? null;

  if (item.isLoading) {
    return (
      <main className="p-8">
        <p className="text-sm text-ink-500">Chargement…</p>
      </main>
    );
  }

  if (!item.data) {
    return (
      <main className="p-8">
        <Card>
          <CardContent>
            <p className="text-sm italic text-ink-500">Article introuvable.</p>
            <Link href="/inventory/items">
              <Button variant="outline" className="mt-4">Tous les articles</Button>
            </Link>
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
    <main className="space-y-6">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Articles", href: "/inventory/items" },
          { label: it.name },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker={STOCK_ITEM_KIND_LABEL[it.kind] ?? it.kind}
        title={it.name}
        description={it.description ?? `Réf. ${it.sku}`}
        actions={
          <div className="flex flex-wrap items-center gap-2">
            {it.is_active ? (
              <Tooltip description="Masquer cet article des listes actives. Son historique est conservé et l'article peut être réactivé.">
                <Button
                  variant="outline"
                  onClick={() => setConfirmArchive(true)}
                >
                  <Archive className="mr-2 h-4 w-4" />
                  Archiver
                </Button>
              </Tooltip>
            ) : (
              <Tooltip description="Remettre l'article dans les listes actives. Ses mouvements et son historique sont conservés.">
                <Button
                  variant="outline"
                  onClick={() => setConfirmRestore(true)}
                  disabled={restore.isPending}
                  isLoading={restore.isPending}
                >
                  <ArchiveRestore className="mr-2 h-4 w-4" />
                  Réactiver
                </Button>
              </Tooltip>
            )}
            <Tooltip description="Ouvrir le formulaire complet : nom, prix, unités, entrepôt par défaut, taxes, méthode de valorisation.">
              <Link href={`/inventory/items/${id}/edit`}>
                <Button variant="primary">
                  <Pencil className="mr-2 h-4 w-4" />
                  Modifier
                </Button>
              </Link>
            </Tooltip>
          </div>
        }
      />

      {!it.is_active && (
        <Card className="border-l-4 border-l-amber-500 bg-amber-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <Archive className="h-5 w-5 text-amber-700" />
              <div>
                <p className="font-medium text-amber-900">Article archivé</p>
                <p className="text-sm text-amber-700">
                  Cet article n'apparaît plus dans les listes actives. Son historique reste consultable.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {outOfStock && it.is_active && (
        <Card className="border-l-4 border-l-ruby-500 bg-ruby-50">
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
      {!outOfStock && inLowStock && it.is_active && (
        <Card className="border-l-4 border-l-amber-500 bg-amber-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <AlertTriangle className="h-5 w-5 text-amber-700" />
              <div>
                <p className="font-medium text-amber-900">Stock sous le seuil</p>
                <p className="text-sm text-amber-700">
                  Quantité actuelle : {formatQuantity(totalQty, UNIT_LABEL[it.unit])}.
                  Seuil minimum : {formatQuantity(it.min_stock, UNIT_LABEL[it.unit])}.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {/* Photo principale + KPIs */}
      <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
        <Card className="md:col-span-1">
          <CardContent className="flex h-full flex-col">
            <div className="relative aspect-square w-full overflow-hidden rounded-md bg-canvas-subtle">
              {primary?.url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={primary.url}
                  alt={it.name}
                  className="h-full w-full object-cover"
                />
              ) : (
                <div className="flex h-full w-full flex-col items-center justify-center gap-2 text-ink-400">
                  <Package className="h-12 w-12" />
                  <p className="text-xs">Aucune photo</p>
                </div>
              )}
            </div>
            <div className="mt-3 flex items-center justify-between text-xs text-ink-500">
              <span>Photo principale</span>
              <Link
                href={`/inventory/items/${id}/edit`}
                className="text-gold-700 hover:underline"
              >
                Modifier
              </Link>
            </div>
          </CardContent>
        </Card>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 md:col-span-2">
          <Card>
            <CardContent>
              <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                Stock total
              </p>
              <p className="mt-3 font-display text-2xl text-ink-900 tabular-nums">
                {formatQuantity(totalQty, UNIT_LABEL[it.unit])}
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
      </div>

      {/* Actions rapides */}
      {it.is_active && (
        <div className="flex flex-wrap gap-2">
          <Tooltip description="Saisir un mouvement (entrée, sortie, ajustement, perte, casse…) pour cet article.">
            <Button onClick={() => setMovementDialog(true)}>
              <Plus className="mr-2 h-4 w-4" />
              Enregistrer un mouvement
            </Button>
          </Tooltip>
          <Tooltip description="Déplacer du stock de cet article vers un autre entrepôt de même type.">
            <Link href={`/inventory/transfers/new?item=${id}`}>
              <Button variant="outline">
                <ArrowLeftRight className="mr-2 h-4 w-4" />
                Transférer depuis cet article
              </Button>
            </Link>
          </Tooltip>
          <Tooltip description="Déclarer une perte (casse, vol, péremption) qui sera tracée comme un mouvement WASTAGE.">
            <Button
              variant="outline"
              onClick={() => setMovementDialog(true)}
            >
              <AlertTriangle className="mr-2 h-4 w-4 text-ruby-700" />
              Déclarer une perte / casse
            </Button>
          </Tooltip>
        </div>
      )}

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle>Niveau par emplacement</CardTitle>
            <CardDescription>
              Quantité disponible dans chaque entrepôt. Les soldes sont
              recalculés à partir des mouvements (append-only).
            </CardDescription>
          </CardHeader>
          <CardContent>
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
                          {wh && WAREHOUSE_KIND_LABEL[wh.kind]}
                        </p>
                      </div>
                    </div>
                    <div className="text-right">
                      <p className="font-medium text-ink-900">
                        {formatQuantity(qty, UNIT_LABEL[it.unit])}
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
                <dd className="text-ink-900">{STOCK_ITEM_KIND_LABEL[it.kind]}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Unité</dt>
                <dd className="text-ink-900">{UNIT_LABEL[it.unit]}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Seuil minimum</dt>
                <dd className="text-ink-900">
                  {formatQuantity(it.min_stock, UNIT_LABEL[it.unit])}
                </dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-ink-500">Seuil maximum</dt>
                <dd className="text-ink-900">
                  {it.max_stock
                    ? formatQuantity(it.max_stock, UNIT_LABEL[it.unit])
                    : "—"}
                </dd>
              </div>
              <div className="flex items-center justify-between">
                <dt className="flex items-center gap-1.5 text-ink-500">
                  Méthode de valorisation
                  <Tooltip description="Algorithme utilisé pour valoriser le stock moyen. AVG_COST = coût moyen pondéré, calculé à chaque réception. FIFO / LIFO = traçabilité par lot (V2).">
                    <HelpCircle className="h-3.5 w-3.5" />
                  </Tooltip>
                </dt>
                <dd className="text-ink-900">{it.valuation_method}</dd>
              </div>
              <div className="flex items-center justify-between">
                <dt className="flex items-center gap-1.5 text-ink-500">
                  Périssable
                  <Tooltip description="Active le suivi de la date de péremption par lot. Les mouvements peuvent préciser une date d'expiration.">
                    <HelpCircle className="h-3.5 w-3.5" />
                  </Tooltip>
                </dt>
                <dd className="text-ink-900">
                  <Badge variant={it.is_perishable ? "warning" : "muted"}>
                    {it.is_perishable ? "Oui" : "Non"}
                  </Badge>
                </dd>
              </div>
              <div className="flex items-center justify-between">
                <dt className="flex items-center gap-1.5 text-ink-500">
                  Suivi par lot
                  <Tooltip description="Chaque entrée est tracée par numéro de lot (HACCP, traçabilité sanitaire). Active la gestion des dates de péremption.">
                    <HelpCircle className="h-3.5 w-3.5" />
                  </Tooltip>
                </dt>
                <dd className="text-ink-900">
                  <Badge variant={it.track_lots ? "info" : "muted"}>
                    {it.track_lots ? "Oui" : "Non"}
                  </Badge>
                </dd>
              </div>
              {it.barcode && (
                <div className="flex justify-between">
                  <dt className="text-ink-500">Code-barres</dt>
                  <dd className="font-mono text-ink-900">{it.barcode}</dd>
                </div>
              )}
              <div className="flex justify-between">
                <dt className="text-ink-500">Statut</dt>
                <dd>
                  <Badge variant={it.is_active ? "success" : "muted"}>
                    {it.is_active ? "Actif" : "Archivé"}
                  </Badge>
                </dd>
              </div>
            </dl>
          </CardContent>
        </Card>
      </div>

      {/* Photos */}
      {it.is_active && <StockItemImages itemId={id} />}

      {/* Lots + péremption */}
      {it.track_lots && <ItemLotsCard itemId={id} />}

      {/* Mouvements */}
      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Historique des mouvements</CardTitle>
            <CardDescription>
              Toutes les entrées et sorties de stock. Les mouvements proviennent des
              ventes, réceptions fournisseurs, transferts, ajustements d'inventaire…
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
                  <Badge variant={STOCK_MOVEMENT_VARIANT[row.type] ?? stockMovementVariant(row.quantity)}>
                    {STOCK_MOVEMENT_LABEL[row.type] ?? row.type}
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
                  return (
                    <span className={`inline-flex items-center gap-1 font-medium ${
                      qty > 0 ? "text-emerald-700" : "text-ruby-700"
                    }`}>
                      {qty > 0 ? "↑" : "↓"} {formatQuantity(Math.abs(qty), UNIT_LABEL[it.unit])}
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

      <StockMovementDialog
        open={movementDialog}
        onClose={() => setMovementDialog(false)}
        stockItemId={id}
        warehouseId={it.default_warehouse_id ?? undefined}
        onSuccess={() => {
          levels.refetch();
          movements.refetch();
        }}
      />

      <ConfirmDialog
        open={confirmArchive}
        title="Archiver cet article ?"
        description="Il n'apparaîtra plus dans les listes actives ni dans les nouveaux mouvements. Son historique reste conservé et l'article peut être réactivé."
        confirmLabel="Archiver"
        variant="destructive"
        loading={archive.isPending}
        onConfirm={async () => {
          try {
            await archive.mutateAsync(id);
            setConfirmArchive(false);
            toast.success("Article archivé.");
          } catch (err) {
            toast.error(friendlyApiMessage(err));
          }
        }}
        onClose={() => setConfirmArchive(false)}
      />

      <ConfirmDialog
        open={confirmRestore}
        title="Réactiver cet article ?"
        description="Il sera de nouveau disponible dans le catalogue et les mouvements."
        confirmLabel="Réactiver"
        loading={restore.isPending}
        onConfirm={async () => {
          try {
            await restore.mutateAsync(id);
            setConfirmRestore(false);
            toast.success("Article réactivé.");
          } catch (err) {
            toast.error(friendlyApiMessage(err));
          }
        }}
        onClose={() => setConfirmRestore(false)}
      />
    </main>
  );
}