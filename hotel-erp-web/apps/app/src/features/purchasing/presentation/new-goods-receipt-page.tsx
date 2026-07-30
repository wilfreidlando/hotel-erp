"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useStockWarehouses } from "@/features/inventory/hooks";
import { useCreateGoodsReceipt } from "@/features/purchasing/hooks";
import { usePurchaseOrder } from "@/features/purchasing/hooks";
import { formatCurrency, formatDate } from "@/presentation/formatters";
import { PackageOpen, Save } from "lucide-react";
import type { UUID } from "@hotel-erp/domain-types";

export function NewGoodsReceiptPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const router = useRouter();
  const create = useCreateGoodsReceipt();

  const [poId, setPoId] = React.useState("");
  const [deliveryNoteRef, setDeliveryNoteRef] = React.useState("");
  const [lines, setLines] = React.useState<Array<{
    po_line_id: string;
    warehouse_id: string;
    quantity_received: string;
    unit_cost: string;
  }>>([]);
  const [notes, setNotes] = React.useState("");

  const purchaseOrders = useQuery({
    queryKey: ["po-list-for-receipt", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.listPurchaseOrders({
        establishment_id: establishmentId,
      } as { establishment_id: UUID });
      return res.data;
    },
    enabled: !!session,
  });

  const warehouses = useStockWarehouses({ establishment_id: establishmentId });

  const posWithOrders = (purchaseOrders.data ?? []).filter((po) =>
    po.status === "SENT" || po.status === "PARTIALLY_RECEIVED",
  );

  const handlePOSelect = (id: string) => {
    setPoId(id);
    const po = purchaseOrders.data?.find((p) => p.id === id);
    if (po) {
      const firstWh = warehouses.data?.data?.find((w) => w.kind === "KITCHEN")?.id
        ?? warehouses.data?.data?.find((w) => w.kind === "ECONOMAT")?.id
        ?? warehouses.data?.data?.[0]?.id;
      setLines(
        po.lines.map((l) => ({
          po_line_id: l.id,
          warehouse_id: firstWh ?? "",
          quantity_received: String(Number(l.quantity_ordered) - Number(l.quantity_received)),
          unit_cost: l.unit_cost,
        })),
      );
    }
  };

  const handleSubmit = async () => {
    if (!poId || lines.length === 0) {
      alert("Sélectionnez un bon de commande et vérifiez les lignes.");
      return;
    }
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      po_id: poId,
      delivery_note_ref: deliveryNoteRef || null,
      notes: notes || null,
      lines: lines.map((l) => ({
        po_line_id: l.po_line_id,
        warehouse_id: l.warehouse_id,
        quantity_received: l.quantity_received,
        unit_cost: l.unit_cost,
        accepted: true,
      })),
    });
    router.push(`/purchasing/receipts/${result.id}`);
  };

  const updateLine = (idx: number, field: string, value: string) => {
    setLines(lines.map((l, i) => (i === idx ? { ...l, [field]: value } : l)));
  };

  return (
    <main className="mx-auto max-w-4xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Réceptions", href: "/purchasing/receipts" },
          { label: "Nouvelle" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouvelle réception"
        description="Enregistrer la marchandise livrée. La validation met à jour automatiquement le stock."
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Bon de commande lié</CardTitle>
        </CardHeader>
        <CardContent>
          <select
            value={poId}
            onChange={(e) => handlePOSelect(e.target.value)}
            className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
          >
            <option value="">— Choisir un bon de commande —</option>
            {posWithOrders.map((po) => (
              <option key={po.id} value={po.id}>
                {po.number} — {formatDate(po.order_date)} — {formatCurrency(po.total, po.currency)}
              </option>
            ))}
          </select>
        </CardContent>
      </Card>

      {poId && (
        <>
          <Card className="mb-6">
            <CardHeader>
              <CardTitle>Lignes à réceptionner</CardTitle>
              <CardDescription>
                Ajustez les quantités reçues si elles diffèrent de la commande. Sélectionnez l'entrepôt de destination.
              </CardDescription>
            </CardHeader>
            <CardContent>
              <ul className="space-y-3">
                {lines.map((line, idx) => (
                  <li key={idx} className="grid grid-cols-1 gap-3 rounded-md border border-ink-100 p-3 md:grid-cols-[2fr_1fr_1fr]">
                    <select
                      value={line.warehouse_id}
                      onChange={(e) => updateLine(idx, "warehouse_id", e.target.value)}
                      className="rounded-md border border-ink-200 px-3 py-2 text-sm"
                    >
                      <option value="">— Entrepôt —</option>
                      {warehouses.data?.data?.map((w) => (
                        <option key={w.id} value={w.id}>{w.name}</option>
                      ))}
                    </select>
                    <Input
                      type="number"
                      placeholder="Quantité reçue"
                      value={line.quantity_received}
                      onChange={(e) => updateLine(idx, "quantity_received", e.target.value)}
                      min="0"
                      step="any"
                    />
                    <Input
                      type="number"
                      placeholder="Coût unitaire"
                      value={line.unit_cost}
                      onChange={(e) => updateLine(idx, "unit_cost", e.target.value)}
                      step="0.0001"
                    />
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>

          <Card className="mb-6">
            <CardHeader>
              <CardTitle>Référence du bon de livraison</CardTitle>
            </CardHeader>
            <CardContent>
              <Input
                value={deliveryNoteRef}
                onChange={(e) => setDeliveryNoteRef(e.target.value)}
                placeholder="Référence du BL transporteur"
              />
            </CardContent>
          </Card>

          <Card className="mb-6">
            <CardHeader>
              <CardTitle>Notes</CardTitle>
            </CardHeader>
            <CardContent>
              <textarea
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                rows={2}
                placeholder="Remarques, manquant, casse, …"
                className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
              />
            </CardContent>
          </Card>
        </>
      )}

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>Annuler</Button>
        <Button variant="primary" onClick={handleSubmit} disabled={!poId || create.isPending}>
          <Save className="mr-2 h-4 w-4" />
          Valider la réception
        </Button>
      </div>
    </main>
  );
}
