"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useCreatePurchaseRequest } from "@/features/purchasing/hooks";
import { useStockItems } from "@/features/inventory/hooks";
import { Plus, Trash2, ScrollText } from "lucide-react";
import { formatCurrency } from "@/presentation/formatters";

interface LineRow {
  item_id: string;
  quantity: string;
  estimated_unit_cost: string;
}

export function NewPurchaseRequestPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const router = useRouter();
  const create = useCreatePurchaseRequest();
  const items = useStockItems({ establishment_id: establishmentId });

  const [justification, setJustification] = React.useState("");
  const [dueDate, setDueDate] = React.useState("");
  const [lines, setLines] = React.useState<LineRow[]>([
    { item_id: "", quantity: "1", estimated_unit_cost: "0" },
  ]);

  const addLine = () => {
    setLines([...lines, { item_id: "", quantity: "1", estimated_unit_cost: "0" }]);
  };

  const removeLine = (idx: number) => {
    setLines(lines.filter((_, i) => i !== idx));
  };

  const updateLine = (idx: number, field: keyof LineRow, value: string) => {
    setLines(lines.map((l, i) => (i === idx ? { ...l, [field]: value } : l)));
  };

  const totalEstimated = lines.reduce((sum, l) => {
    const item = items.data?.data?.find((i) => i.id === l.item_id);
    const cost = item ? Number(item.cost_price) : Number(l.estimated_unit_cost);
    return sum + Number(l.quantity || 0) * cost;
  }, 0);

  const handleSubmit = async () => {
    if (!justification) {
      alert("Indiquez un motif pour la demande.");
      return;
    }
    if (lines.length === 0 || lines.every((l) => !l.item_id)) {
      alert("Ajoutez au moins un article.");
      return;
    }
    const validLines = lines.filter((l) => l.item_id && Number(l.quantity) > 0).map((l) => {
      const item = items.data?.data?.find((i) => i.id === l.item_id);
      return {
        stock_item_id: l.item_id,
        description: item?.name ?? "Article",
        quantity: l.quantity,
        estimated_unit_cost: l.estimated_unit_cost || "0",
      };
    });
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      justification,
      due_date: dueDate || null,
      lines: validLines,
    });
    router.push(`/purchasing/request/${result.id}`);
  };

  return (
    <main className="mx-auto max-w-4xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Demandes", href: "/purchasing/request" },
          { label: "Nouvelle" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouvelle demande d'achat"
        description="Une demande sert à formaliser un besoin interne avant de commander chez un fournisseur."
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Informations</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Motif</label>
              <textarea
                value={justification}
                onChange={(e) => setJustification(e.target.value)}
                rows={2}
                placeholder="Pourquoi cet achat est-il nécessaire ?"
                className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Date souhaitée</label>
              <Input
                type="date"
                value={dueDate}
                onChange={(e) => setDueDate(e.target.value)}
              />
            </div>
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Articles à commander</CardTitle>
            <CardDescription>
              Sélectionnez les articles et indiquez la quantité. Le coût est pré-rempli à partir du catalogue.
            </CardDescription>
          </div>
          <Button onClick={addLine} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            Ajouter une ligne
          </Button>
        </CardHeader>
        <CardContent>
          <ul className="space-y-3">
            {lines.map((line, idx) => (
              <li key={idx} className="grid grid-cols-1 gap-3 rounded-md border border-ink-100 p-3 md:grid-cols-[2fr_1fr_1fr_auto]">
                <select
                  value={line.item_id}
                  onChange={(e) => {
                    updateLine(idx, "item_id", e.target.value);
                    const item = items.data?.data?.find((i) => i.id === e.target.value);
                    if (item) {
                      updateLine(idx, "estimated_unit_cost", item.cost_price);
                    }
                  }}
                  className="rounded-md border border-ink-200 px-3 py-2 text-sm"
                >
                  <option value="">— Choisir un article —</option>
                  {items.data?.data?.map((it) => (
                    <option key={it.id} value={it.id}>
                      {it.name} ({it.sku})
                    </option>
                  ))}
                </select>
                <Input
                  type="number"
                  placeholder="Quantité"
                  value={line.quantity}
                  onChange={(e) => updateLine(idx, "quantity", e.target.value)}
                  min="0"
                  step="any"
                />
                <Input
                  type="number"
                  placeholder="Coût unitaire"
                  value={line.estimated_unit_cost}
                  onChange={(e) => updateLine(idx, "estimated_unit_cost", e.target.value)}
                  step="0.0001"
                />
                <button
                  type="button"
                  onClick={() => removeLine(idx)}
                  className="rounded-md p-2 text-ruby-700 hover:bg-ruby-50"
                  title="Retirer"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              </li>
            ))}
          </ul>
        </CardContent>
      </Card>

      <Card variant="gold">
        <CardContent>
          <div className="flex items-center justify-between">
            <span className="text-sm text-ink-500">Total estimé</span>
            <span className="font-display text-2xl text-ink-900">{formatCurrency(totalEstimated)}</span>
          </div>
        </CardContent>
      </Card>

      <div className="mt-6 flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>
          Annuler
        </Button>
        <Button variant="primary" onClick={handleSubmit} disabled={create.isPending}>
          <ScrollText className="mr-2 h-4 w-4" />
          Soumettre la demande
        </Button>
      </div>
    </main>
  );
}
