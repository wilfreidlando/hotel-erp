"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useCreatePurchaseOrder } from "@/features/purchasing/hooks";
import { useSuppliersQuery } from "@/features/purchasing/hooks";
import { useStockItems } from "@/features/inventory/hooks";
import { formatCurrency, UNIT_LABELS } from "@/presentation/formatters";
import { Plus, Trash2, ShoppingCart } from "lucide-react";

interface LineRow {
  stock_item_id: string;
  description: string;
  quantity_ordered: string;
  unit: string;
  unit_cost: string;
}

export function NewPurchaseOrderPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const router = useRouter();
  const create = useCreatePurchaseOrder();
  const suppliers = useSuppliersQuery({ establishment_id: establishmentId });
  const items = useStockItems({ establishment_id: establishmentId });

  const [supplierId, setSupplierId] = React.useState("");
  const [orderDate, setOrderDate] = React.useState(new Date().toISOString().slice(0, 10));
  const [expectedDelivery, setExpectedDelivery] = React.useState("");
  const [lines, setLines] = React.useState<LineRow[]>([
    { stock_item_id: "", description: "", quantity_ordered: "1", unit: "UNIT", unit_cost: "0" },
  ]);
  const [notes, setNotes] = React.useState("");

  const total = lines.reduce((sum, l) => sum + Number(l.quantity_ordered || 0) * Number(l.unit_cost || 0), 0);

  const handleSubmit = async () => {
    if (!supplierId) {
      alert("Sélectionnez un fournisseur.");
      return;
    }
    const validLines = lines.filter((l) => l.stock_item_id && Number(l.quantity_ordered) > 0);
    if (validLines.length === 0) {
      alert("Ajoutez au moins un article.");
      return;
    }
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      supplier_id: supplierId,
      order_date: orderDate,
      expected_delivery_date: expectedDelivery || null,
      notes: notes || null,
      lines: validLines.map((l) => ({
        stock_item_id: l.stock_item_id,
        description: l.description,
        quantity_ordered: l.quantity_ordered,
        unit: l.unit,
        unit_cost: l.unit_cost,
      })),
    });
    router.push(`/purchasing/orders/${result.id}`);
  };

  return (
    <main className="mx-auto max-w-4xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Bons de commande", href: "/purchasing/orders" },
          { label: "Nouveau" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouveau bon de commande"
        description="Préparation d'une commande fournisseur. Une fois validé, vous pourrez l'envoyer et suivre la livraison."
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Fournisseur & dates</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Fournisseur</label>
              <select
                value={supplierId}
                onChange={(e) => setSupplierId(e.target.value)}
                className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
              >
                <option value="">— Choisir —</option>
                {suppliers.data?.data?.map((s) => (
                  <option key={s.id} value={s.id}>{s.name} — {s.payment_terms_days}j</option>
                ))}
              </select>
            </div>
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Date de commande</label>
              <Input type="date" value={orderDate} onChange={(e) => setOrderDate(e.target.value)} />
            </div>
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Livraison prévue</label>
              <Input type="date" value={expectedDelivery} onChange={(e) => setExpectedDelivery(e.target.value)} />
            </div>
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Articles</CardTitle>
            <CardDescription>Coût unitaire pré-rempli depuis le catalogue.</CardDescription>
          </div>
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              setLines([...lines, { stock_item_id: "", description: "", quantity_ordered: "1", unit: "UNIT", unit_cost: "0" }])
            }
          >
            <Plus className="mr-2 h-4 w-4" />
            Ligne
          </Button>
        </CardHeader>
        <CardContent>
          <ul className="space-y-3">
            {lines.map((line, idx) => (
              <li key={idx} className="grid grid-cols-1 gap-3 rounded-md border border-ink-100 p-3 md:grid-cols-[2fr_1fr_1fr_auto]">
                <select
                  value={line.stock_item_id}
                  onChange={(e) => {
                    const item = items.data?.data?.find((i) => i.id === e.target.value);
                    setLines(lines.map((l, i) =>
                      i === idx
                        ? {
                            ...l,
                            stock_item_id: e.target.value,
                            description: item?.name ?? "",
                            unit: item?.unit ?? "UNIT",
                            unit_cost: item?.cost_price ?? "0",
                          }
                        : l,
                    ));
                  }}
                  className="rounded-md border border-ink-200 px-3 py-2 text-sm"
                >
                  <option value="">— Article —</option>
                  {items.data?.data?.map((it) => (
                    <option key={it.id} value={it.id}>{it.name} ({it.sku})</option>
                  ))}
                </select>
                <Input
                  type="number"
                  placeholder="Quantité"
                  value={line.quantity_ordered}
                  onChange={(e) =>
                    setLines(lines.map((l, i) => (i === idx ? { ...l, quantity_ordered: e.target.value } : l)))
                  }
                  min="0"
                  step="any"
                />
                <Input
                  type="number"
                  placeholder="Coût unitaire"
                  value={line.unit_cost}
                  onChange={(e) =>
                    setLines(lines.map((l, i) => (i === idx ? { ...l, unit_cost: e.target.value } : l)))
                  }
                  step="0.0001"
                />
                <button
                  type="button"
                  onClick={() => setLines(lines.filter((_, i) => i !== idx))}
                  className="rounded-md p-2 text-ruby-700 hover:bg-ruby-50"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              </li>
            ))}
          </ul>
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
            placeholder="Instructions de livraison, références, contact…"
            className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
          />
        </CardContent>
      </Card>

      <Card variant="gold" className="mb-6">
        <CardContent>
          <div className="flex items-center justify-between">
            <span className="text-sm text-ink-500">Total HT</span>
            <span className="font-display text-2xl text-ink-900">{formatCurrency(total)}</span>
          </div>
        </CardContent>
      </Card>

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>Annuler</Button>
        <Button variant="primary" onClick={handleSubmit} disabled={create.isPending}>
          <ShoppingCart className="mr-2 h-4 w-4" />
          Créer le bon de commande
        </Button>
      </div>
    </main>
  );
}
