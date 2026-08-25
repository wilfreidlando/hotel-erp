"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { ArrowRight, ArrowLeftRight, Warehouse } from "lucide-react";
import {
  useStockWarehouses, useStockItems, useCreateStockTransfer,
} from "@/features/inventory/hooks";
import { formatQuantity } from "@/presentation/formatters";
import {
  STOCK_ITEM_KIND_LABEL,
  UNIT_LABEL,
  WAREHOUSE_KIND_LABEL,
} from "@/presentation/status/status-registry";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { UUID } from "@hotel-erp/domain-types";

export function NewTransferPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const router = useRouter();
  const searchParams = useSearchParams();
  const preselectedItem = searchParams.get("item") ?? "";
  const toast = useToast();

  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const items = useStockItems({ establishment_id: establishmentId, per_page: 200 });
  const create = useCreateStockTransfer();

  const [sourceId, setSourceId] = React.useState<string>("");
  const [targetId, setTargetId] = React.useState<string>("");
  const [reason, setReason] = React.useState("");
  const [lines, setLines] = React.useState<Array<{ item_id: string; quantity: string }>>([]);
  const [newItemId, setNewItemId] = React.useState(preselectedItem);
  const [newQty, setNewQty] = React.useState("");

  // Pre-select the item from the URL ?item=…
  React.useEffect(() => {
    if (preselectedItem && newItemId === "" && lines.length === 0) {
      setNewItemId(preselectedItem);
    }
  }, [preselectedItem, newItemId, lines.length]);

  const sourceWarehouse = warehouses.data?.data?.find((w) => w.id === sourceId);
  const targetWarehouse = warehouses.data?.data?.find((w) => w.id === targetId);

  // BAR ↔ KITCHEN segregation rule: only same-kind transfers.
  const isCompatible = sourceWarehouse && targetWarehouse
    ? sourceWarehouse.kind === targetWarehouse.kind
    : true;

  const handleAddLine = () => {
    if (!newItemId || !newQty) return;
    const qty = Number(newQty);
    if (!Number.isFinite(qty) || qty <= 0) {
      toast.error("La quantité doit être un nombre positif.");
      return;
    }
    setLines([...lines, { item_id: newItemId, quantity: newQty }]);
    setNewItemId("");
    setNewQty("");
  };

  const handleSubmit = async () => {
    if (!sourceId || !targetId || lines.length === 0) return;
    try {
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
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  return (
    <div className="space-y-6 max-w-4xl">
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
                    {wh.name} ({WAREHOUSE_KIND_LABEL[wh.kind]})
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
                      {wh.name} ({WAREHOUSE_KIND_LABEL[wh.kind]})
                    </option>
                  ))}
              </select>
            </div>
          </div>
          {!isCompatible && sourceWarehouse && targetWarehouse && (
            <div className="mt-4 rounded-md bg-ruby-50 p-3 text-sm text-ruby-700">
              ⚠ Le transfert entre {WAREHOUSE_KIND_LABEL[sourceWarehouse.kind]} et {WAREHOUSE_KIND_LABEL[targetWarehouse.kind]} n'est pas autorisé pour respecter la séparation cuisine/bar.
            </div>
          )}
        </CardContent>
      </Card>

      {/* Lignes */}
      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Articles à transférer</CardTitle>
          <CardDescription>
            Sélectionnez les articles et les quantities à à déplacer.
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
                        {STOCK_ITEM_KIND_LABEL[item?.kind as keyof typeof STOCK_ITEM_KIND_LABEL] ?? "Autre"} — {item?.sku}
                      </p>
                    </div>
                    <div className="flex items-center gap-3">
                      <span className="font-medium text-ink-900">
                        {formatQuantity(line.quantity, UNIT_LABEL[item?.unit as keyof typeof UNIT_LABEL] ?? "UNIT")}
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
          isLoading={create.isPending}
        >
          Effectuer le transfert
          <ArrowRight className="ml-2 h-4 w-4" />
        </Button>
      </div>
    </div>
  );
}