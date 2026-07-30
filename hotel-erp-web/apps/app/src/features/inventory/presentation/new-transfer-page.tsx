"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { ArrowRight, ArrowLeftRight, Warehouse } from "lucide-react";
import {
  useStockWarehouses, useStockItems, useCreateStockTransfer,
} from "@/features/inventory/hooks";
import {
  formatQuantity, formatCurrency,
  STOCK_ITEM_KIND_LABELS, UNIT_LABELS, WAREHOUSE_KIND_LABELS,
} from "@/presentation/formatters";
import type { UUID } from "@hotel-erp/domain-types";

export function NewTransferPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const items = useStockItems({ establishment_id: establishmentId });
  const create = useCreateStockTransfer();
  const router = useRouter();

  const [sourceId, setSourceId] = React.useState<string>("");
  const [targetId, setTargetId] = React.useState<string>("");
  const [reason, setReason] = React.useState("");
  const [lines, setLines] = React.useState<Array<{ item_id: string; quantity: string }>>([]);
  const [newItemId, setNewItemId] = React.useState("");
  const [newQty, setNewQty] = React.useState("");

  const sourceWarehouse = warehouses.data?.data?.find((w) => w.id === sourceId);
  const targetWarehouse = warehouses.data?.data?.find((w) => w.id === targetId);

  // BAR ↔ KITCHEN segregation rule: only same-kind transfers
  const isCompatible = sourceWarehouse && targetWarehouse
    ? sourceWarehouse.kind === targetWarehouse.kind
    : true;

  const handleAddLine = () => {
    if (!newItemId || !newQty) return;
    setLines([...lines, { item_id: newItemId, quantity: newQty }]);
    setNewItemId("");
    setNewQty("");
  };

  const handleSubmit = async () => {
    if (!sourceId || !targetId || lines.length === 0) return;
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      source_warehouse_id: sourceId,
      target_warehouse_id: targetId,
      reason: reason || null,
      lines: lines.map((l) => ({
        stock_item_id: l.item_id,
        quantity: l.quantity,
      })),
    });
    router.push(`/inventory/transfers/${result.id}`);
  };

  return (
    <main className="mx-auto max-w-4xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Transferts", href: "/inventory/transfers" },
          { label: "Nouveau" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouveau transfert inter-magasins"
        description="Déplacer du stock d'un entrepôt à un autre. La quantité est débitée du magasin source et créditée au magasin destination."
      />

      {/* Entrepôts */}
      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Entrepôts</CardTitle>
          <CardDescription>
            <strong>Règle :</strong> un transfert reste entre entrepôts de même type (cuisine vers cuisine, bar vers bar).
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-[1fr_auto_1fr]">
            <div>
              <label className="mb-2 block text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                Source
              </label>
              <select
                value={sourceId}
                onChange={(e) => setSourceId(e.target.value)}
                className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
              >
                <option value="">— Choisir —</option>
                {warehouses.data?.data?.map((wh) => (
                  <option key={wh.id} value={wh.id}>
                    {wh.name} ({WAREHOUSE_KIND_LABELS[wh.kind]})
                  </option>
                ))}
              </select>
            </div>
            <div className="flex items-end justify-center pb-2">
              <ArrowLeftRight className="h-5 w-5 text-ink-400" />
            </div>
            <div>
              <label className="mb-2 block text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                Destination
              </label>
              <select
                value={targetId}
                onChange={(e) => setTargetId(e.target.value)}
                className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
              >
                <option value="">— Choisir —</option>
                {warehouses.data?.data
                  ?.filter((w) => w.id !== sourceId)
                  .map((wh) => (
                    <option key={wh.id} value={wh.id}>
                      {wh.name} ({WAREHOUSE_KIND_LABELS[wh.kind]})
                    </option>
                  ))}
              </select>
            </div>
          </div>
          {!isCompatible && sourceWarehouse && targetWarehouse && (
            <div className="mt-4 rounded-md bg-ruby-50 p-3 text-sm text-ruby-700">
              ⚠ Le transfert entre {WAREHOUSE_KIND_LABELS[sourceWarehouse.kind]} et {WAREHOUSE_KIND_LABELS[targetWarehouse.kind]} n'est pas autorisé pour respecter la séparation cuisine/bar.
            </div>
          )}
        </CardContent>
      </Card>

      {/* Lignes */}
      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Articles à transférer</CardTitle>
          <CardDescription>
            Sélectionnez les articles et les quantités à déplacer.
          </CardDescription>
        </CardHeader>
        <CardContent>
          {/* Formulaire d'ajout */}
          <div className="mb-4 grid grid-cols-1 gap-3 md:grid-cols-[1fr_auto_auto]">
            <select
              value={newItemId}
              onChange={(e) => setNewItemId(e.target.value)}
              className="rounded-md border border-ink-200 px-3 py-2 text-sm"
            >
              <option value="">— Article —</option>
              {items.data?.data?.map((it) => (
                <option key={it.id} value={it.id}>
                  {it.name} ({it.sku})
                </option>
              ))}
            </select>
            <Input
              type="number"
              placeholder="Quantité"
              value={newQty}
              onChange={(e) => setNewQty(e.target.value)}
              className="md:w-32"
              min="0"
              step="any"
            />
            <Button onClick={handleAddLine} variant="outline" size="sm">
              Ajouter
            </Button>
          </div>

          {lines.length === 0 ? (
            <p className="text-sm italic text-ink-400">Aucun article ajouté.</p>
          ) : (
            <ul className="divide-y divide-ink-100">
              {lines.map((line, idx) => {
                const item = items.data?.data?.find((i) => i.id === line.item_id);
                return (
                  <li key={idx} className="flex items-center justify-between py-2.5">
                    <div>
                      <p className="font-medium text-ink-900">{item?.name}</p>
                      <p className="text-xs text-ink-500">
                        {STOCK_ITEM_KIND_LABELS[item?.kind ?? "OTHER"]} — {item?.sku}
                      </p>
                    </div>
                    <div className="flex items-center gap-3">
                      <span className="font-medium text-ink-900">
                        {formatQuantity(line.quantity, UNIT_LABELS[item?.unit ?? "UNIT"])}
                      </span>
                      <button
                        type="button"
                        onClick={() => setLines(lines.filter((_, i) => i !== idx))}
                        className="text-xs text-ruby-700 hover:text-ruby-900"
                      >
                        Retirer
                      </button>
                    </div>
                  </li>
                );
              })}
            </ul>
          )}
        </CardContent>
      </Card>

      {/* Motif */}
      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Motif (optionnel)</CardTitle>
        </CardHeader>
        <CardContent>
          <textarea
            value={reason}
            onChange={(e) => setReason(e.target.value)}
            placeholder="Rééquilibrage cuisine, transfert pour événement, …"
            rows={2}
            className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
          />
        </CardContent>
      </Card>

      <div className="flex justify-end gap-3">
        <Link href="/inventory/transfers">
          <Button variant="outline">Annuler</Button>
        </Link>
        <Button
          variant="primary"
          onClick={handleSubmit}
          disabled={!sourceId || !targetId || !isCompatible || lines.length === 0 || create.isPending}
        >
          Effectuer le transfert
          <ArrowRight className="ml-2 h-4 w-4" />
        </Button>
      </div>
    </main>
  );
}
