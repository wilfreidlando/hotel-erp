"use client";

import * as React from "react";
import {
  Plus, ShoppingBag, ChefHat, Receipt, BedDouble, CreditCard,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  CardHeader,
  CardContent,
  PageSpinner,
  EmptyState,
  Badge,
  Input,
  useToast,
} from "@/presentation/primitives";
import {
  usePosTables, usePosItems, usePosSales,
  useOpenPosSale, useAddPosLine, useSettlePosSale, useTransferPosSaleToFolio,
  useVoidPosLine, useSendPosLinesToKitchen,
} from "./use-pos";
import { useEstablishmentId } from "@hotel-erp/state";
import { cn } from "@hotel-erp/utils";
import type { PosTable, PosSale } from "@hotel-erp/domain-types";

const TABLE_STATUS_VARIANT = {
  free: "success",
  occupied: "warning",
  reserved: "info",
  dirty: "muted",
} as const;

const TABLE_STATUS_LABEL = {
  free: "Libre",
  occupied: "Occupée",
  reserved: "Réservée",
  dirty: "À nettoyer",
} as const;

export function RestaurantPosPage() {
  const establishmentId = useEstablishmentId();
  const tables = usePosTables({ establishment_id: establishmentId ?? undefined });
  const sales = usePosSales({ establishment_id: establishmentId ?? undefined, status: "open" });
  const items = usePosItems({ establishment_id: establishmentId ?? undefined, is_active: true });
  const openSale = useOpenPosSale();
  const addLine = useAddPosLine();
  const sendKitchen = useSendPosLinesToKitchen();
  const settle = useSettlePosSale();
  const transfer = useTransferPosSaleToFolio();
  const voidLine = useVoidPosLine();
  const toast = useToast();

  React.useEffect(() => {
    if (openSale.isSuccess && openSale.data) toast.success(`Vente ${openSale.data.number} ouverte.`);
    if (addLine.isSuccess) toast.success("Article ajouté.");
    if (sendKitchen.isSuccess) toast.success("Commande envoyée en cuisine.");
    if (settle.isSuccess && settle.data) toast.success(`Vente ${settle.data.number} encaissée.`);
    if (transfer.isSuccess) toast.success("Reportée sur le folio.");
    [openSale, addLine, sendKitchen, settle, transfer, voidLine].forEach((m) => {
      if (m.isError && m.error) toast.error(m.error.message);
    });
  }, [
    openSale.isSuccess, openSale.data, openSale.isError, openSale.error,
    addLine.isSuccess, addLine.isError, addLine.error,
    sendKitchen.isSuccess, sendKitchen.isError, sendKitchen.error,
    settle.isSuccess, settle.data, settle.isError, settle.error,
    transfer.isSuccess, transfer.isError, transfer.error,
    voidLine.isError, voidLine.error,
    toast,
  ]);

  const [activeSaleId, setActiveSaleId] = React.useState<string | null>(null);
  const activeSale = sales.data?.data.find((s) => s.id === activeSaleId) ?? null;

  const openSales = sales.data?.data ?? [];
  const tablesData = tables.data?.data ?? [];
  const itemsData = items.data?.data ?? [];

  if (!establishmentId) {
    return <EmptyState title="Aucun établissement actif" description="Sélectionnez un établissement." />;
  }
  if (tables.isLoading) return <PageSpinner label="Chargement du plan de salle…" />;

  return (
    <div className="grid grid-cols-1 gap-4 lg:grid-cols-[1fr_400px]">
      <div className="space-y-6">
        {/* Multivente bar — open sales */}
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <div className="flex items-center gap-2">
              <ShoppingBag className="h-5 w-5 text-gold-600" />
              <p className="font-display text-lg text-ink-900">Ventes ouvertes</p>
              <Badge variant="info">{openSales.length}</Badge>
            </div>
          </CardHeader>
          <CardContent>
            {openSales.length === 0 ? (
              <p className="py-6 text-center text-sm italic text-ink-400">
                Aucune vente en cours.
              </p>
            ) : (
              <div className="flex gap-2 overflow-x-auto pb-2">
                {openSales.map((s) => (
                  <button
                    key={s.id}
                    type="button"
                    onClick={() => setActiveSaleId(s.id)}
                    className={cn(
                      "min-w-[160px] rounded-md border px-3 py-2 text-left transition-colors",
                      activeSaleId === s.id
                        ? "border-gold-500 bg-gold-50"
                        : "border-ink-200 bg-canvas hover:border-ink-300",
                    )}
                  >
                    <p className="font-mono text-xs text-ink-900">{s.number}</p>
                    <p className="text-xs text-ink-500">
                      {s.table_id ? `Table` : "Directe"} · {s.covers} couv.
                    </p>
                    <p className="mt-1 font-mono text-sm tabular-nums text-ink-900">
                      {s.total} {s.currency}
                    </p>
                  </button>
                ))}
              </div>
            )}
          </CardContent>
        </Card>

        {/* Floor plan */}
        <Card>
          <CardHeader>
            <p className="font-display text-lg text-ink-900">Plan de salle</p>
            <p className="text-xs text-ink-500">
              Cliquez sur une table libre pour ouvrir une vente.
            </p>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6">
              {tablesData.map((t) => (
                <button
                  key={t.id}
                  type="button"
                  onClick={() => {
                    if (t.status === "free") {
                      openSale.mutate({
                        establishment_id: establishmentId,
                        table_id: t.id,
                        covers: 2,
                      });
                    } else if (t.current_sale_id) {
                      setActiveSaleId(t.current_sale_id);
                    }
                  }}
                  className={cn(
                    "aspect-square rounded-lg border-2 p-2 text-center transition-all",
                    t.status === "free" && "border-emerald-200 bg-emerald-50 hover:border-emerald-400 hover:shadow-md",
                    t.status === "occupied" && "border-amber-300 bg-amber-50",
                    t.status === "reserved" && "border-royal-300 bg-royal-50",
                    t.status === "dirty" && "border-ink-300 bg-ink-50",
                  )}
                >
                  <p className="font-display text-2xl text-ink-900">{t.number}</p>
                  <p className="mt-1 text-[10px] uppercase tracking-wider text-ink-600">
                    {TABLE_STATUS_LABEL[t.status]}
                  </p>
                  {t.seats > 0 && (
                    <p className="mt-1 text-[10px] text-ink-400">{t.seats} places</p>
                  )}
                </button>
              ))}
            </div>
          </CardContent>
        </Card>

        {/* Catalog */}
        <Card>
          <CardHeader>
            <p className="font-display text-lg text-ink-900">Catalogue</p>
            <p className="text-xs text-ink-500">
              Cliquez sur un article pour l&apos;ajouter à la vente active.
            </p>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
              {itemsData.slice(0, 16).map((it) => (
                <button
                  key={it.id}
                  type="button"
                  disabled={!activeSaleId}
                  onClick={() => activeSaleId && addLine.mutate({ sale_id: activeSaleId, item_id: it.id })}
                  className="rounded-md border border-ink-200 bg-canvas p-3 text-left transition-colors hover:border-gold-500 hover:bg-gold-50 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  <p className="text-sm font-medium text-ink-900">{it.name}</p>
                  <p className="mt-1 font-mono text-xs tabular-nums text-gold-700">{it.price}</p>
                  <p className="mt-0.5 text-[10px] uppercase tracking-wider text-ink-500">{it.station}</p>
                </button>
              ))}
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Right pane — active sale */}
      <div className="lg:sticky lg:top-20 lg:self-start">
        <Card>
          <CardHeader>
            <div className="flex items-center gap-2">
              <Receipt className="h-5 w-5 text-gold-600" />
              <p className="font-display text-lg text-ink-900">
                {activeSale ? `Vente ${activeSale.number}` : "Sélectionnez une vente"}
              </p>
            </div>
          </CardHeader>
          <CardContent>
            {!activeSale ? (
              <p className="py-6 text-center text-sm italic text-ink-400">
                Aucune vente sélectionnée.
              </p>
            ) : (
              <SalePane
                sale={activeSale}
                onSendKitchen={() => sendKitchen.mutate(activeSale.id)}
                onSettle={(pmts) => settle.mutate({ sale_id: activeSale.id, payments: pmts })}
                onTransfer={() => transfer.mutate(activeSale.id)}
                onVoidLine={(lineId, reason) => voidLine.mutate({ lineId, reason })}
              />
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}

function SalePane({
  sale, onSendKitchen, onSettle, onTransfer, onVoidLine,
}: {
  sale: PosSale;
  onSendKitchen: () => void;
  onSettle: (payments: Array<{ method: "CASH" | "CARD" | "OTHER"; amount: string }>) => void;
  onTransfer: () => void;
  onVoidLine: (lineId: string, reason: string) => void;
}) {
  const [settleAmount, setSettleAmount] = React.useState(sale.total);

  return (
    <div className="space-y-4">
      <div className="rounded-md border border-ink-100 bg-canvas-subtle/40 p-3">
        <div className="flex items-baseline justify-between text-sm">
          <span className="text-ink-500">Couverts</span>
          <span className="font-mono tabular-nums text-ink-900">{sale.covers}</span>
        </div>
        <div className="flex items-baseline justify-between text-sm">
          <span className="text-ink-500">Canal</span>
          <Badge variant={sale.channel === "ROOM_CHARGE" ? "info" : "neutral"}>
            {sale.channel === "ROOM_CHARGE" ? "Folio client" : "Direct"}
          </Badge>
        </div>
      </div>

      <div>
        <p className="mb-2 flex items-center gap-1 text-xs font-medium uppercase tracking-wider text-ink-500">
          <ChefHat className="h-3.5 w-3.5" />
          Articles
        </p>
        <div className="space-y-1">
          {sale.lines.length === 0 ? (
            <p className="rounded-md border border-dashed border-ink-200 px-3 py-4 text-center text-xs italic text-ink-400">
              Aucun article. Sélectionnez dans le catalogue.
            </p>
          ) : (
            sale.lines.map((line) => (
              <div key={line.id} className="flex items-center justify-between rounded-md border border-ink-100 px-2 py-1.5">
                <div className="min-w-0 flex-1">
                  <p className="truncate text-xs text-ink-900">
                    {line.quantity} × {line.item_name}
                  </p>
                  {line.modifiers.length > 0 && (
                    <p className="truncate text-[10px] italic text-ink-500">
                      {line.modifiers.join(", ")}
                    </p>
                  )}
                </div>
                <div className="flex items-center gap-2">
                  <span className="font-mono text-xs tabular-nums text-ink-700">{line.amount}</span>
                  <button
                    type="button"
                    onClick={() => {
                      const reason = prompt(`Motif d'annulation pour ${line.item_name} ?`);
                      if (reason) onVoidLine(line.id, reason);
                    }}
                    className="text-xs text-ruby-600 hover:text-ruby-700"
                    aria-label="Annuler l'article"
                  >
                    ×
                  </button>
                </div>
              </div>
            ))
          )}
        </div>
      </div>

      <div className="border-t border-ink-100 pt-3">
        <div className="flex justify-between text-xs">
          <span className="text-ink-500">Sous-total</span>
          <span className="font-mono tabular-nums text-ink-700">{sale.subtotal} {sale.currency}</span>
        </div>
        <div className="mt-1 flex justify-between text-xs">
          <span className="text-ink-500">Taxes</span>
          <span className="font-mono tabular-nums text-ink-700">{sale.tax_total} {sale.currency}</span>
        </div>
        <div className="mt-2 flex justify-between border-t border-ink-100 pt-2">
          <span className="font-display text-lg text-ink-900">Total</span>
          <span className="font-display text-lg tabular-nums text-ink-900">{sale.total} {sale.currency}</span>
        </div>
      </div>

      <div className="flex flex-col gap-2 border-t border-ink-100 pt-3">
        <Button variant="outline" size="sm" onClick={onSendKitchen} leftIcon={<ChefHat className="h-4 w-4" />}>
          Envoyer en cuisine
        </Button>
        {sale.channel === "ROOM_CHARGE" && (
          <Button variant="secondary" size="sm" onClick={onTransfer} leftIcon={<BedDouble className="h-4 w-4" />}>
            Reporter sur le folio
          </Button>
        )}
        {sale.channel === "DIRECT" && (
          <>
            <div className="flex items-center gap-2">
              <Input
                inputSize="sm"
                type="number"
                step="0.01"
                value={settleAmount}
                onChange={(e) => setSettleAmount(e.target.value)}
              />
              <span className="text-xs text-ink-500">{sale.currency}</span>
            </div>
            <div className="grid grid-cols-3 gap-1">
              <Button size="sm" onClick={() => onSettle([{ method: "CASH", amount: settleAmount }])} leftIcon={<span className="font-mono text-xs">€</span>}>
                Cash
              </Button>
              <Button size="sm" onClick={() => onSettle([{ method: "CARD", amount: settleAmount }])} leftIcon={<CreditCard className="h-3.5 w-3.5" />}>
                CB
              </Button>
              <Button size="sm" variant="secondary" onClick={() => onSettle([{ method: "OTHER", amount: settleAmount }])}>
                Autre
              </Button>
            </div>
          </>
        )}
      </div>
    </div>
  );
}
