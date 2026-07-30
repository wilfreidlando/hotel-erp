"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useCreateStockItem } from "@/features/inventory/hooks";
import { Plus, Package, Save } from "lucide-react";
import { formatCurrency } from "@/presentation/formatters";

export function NewStockItemPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const router = useRouter();
  const create = useCreateStockItem();

  const [form, setForm] = React.useState({
    sku: "",
    name: "",
    description: "",
    kind: "FOOD",
    unit: "UNIT",
    cost_price: "0",
    sale_price: "",
    tax_rate: "0.20",
    min_stock: "0",
    reorder_qty: "0",
    barcode: "",
  });

  const handleSubmit = async () => {
    if (!form.sku || !form.name) {
      alert("SKU et nom sont obligatoires.");
      return;
    }
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      sku: form.sku,
      name: form.name,
      description: form.description || null,
      kind: form.kind as "FOOD" | "BEVERAGE" | "CONSUMABLE" | "SPARE_PART" | "LINEN" | "OTHER",
      unit: form.unit as "KG" | "G" | "L" | "CL" | "UNIT" | "BOTTLE" | "CASE" | "HOUR" | "OTHER",
      cost_price: form.cost_price,
      sale_price: form.sale_price || null,
      tax_rate: form.tax_rate,
      min_stock: form.min_stock,
      reorder_qty: form.reorder_qty,
      barcode: form.barcode || null,
    });
    router.push(`/inventory/items/${result.id}`);
  };

  const update = (field: keyof typeof form, value: string) =>
    setForm((f) => ({ ...f, [field]: value }));

  return (
    <main className="mx-auto max-w-4xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Articles", href: "/inventory/items" },
          { label: "Nouveau" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouvel article"
        description="Référence à suivre en stock. Vous pourrez ensuite lier un fournisseur par défaut et un entrepôt."
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Identification</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Field label="SKU" required value={form.sku} onChange={(v) => update("sku", v)} placeholder="ex: BOIS-COCA-33" />
            <Field label="Code-barres" value={form.barcode} onChange={(v) => update("barcode", v)} />
          </div>
          <Field label="Nom" required value={form.name} onChange={(v) => update("name", v)} placeholder="ex: Coca-Cola 33cl" />
          <Field label="Description" value={form.description} onChange={(v) => update("description", v)} />
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Classification</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SelectField
              label="Catégorie"
              value={form.kind}
              onChange={(v) => update("kind", v)}
              options={[
                { value: "FOOD", label: "Alimentation" },
                { value: "BEVERAGE", label: "Boisson" },
                { value: "CONSUMABLE", label: "Consommable" },
                { value: "SPARE_PART", label: "Pièce détachée" },
                { value: "LINEN", label: "Linge" },
                { value: "OTHER", label: "Autre" },
              ]}
            />
            <SelectField
              label="Unité"
              value={form.unit}
              onChange={(v) => update("unit", v)}
              options={[
                { value: "KG", label: "kg" },
                { value: "G", label: "g" },
                { value: "L", label: "L" },
                { value: "CL", label: "cl" },
                { value: "UNIT", label: "unité" },
                { value: "BOTTLE", label: "bouteille" },
                { value: "CASE", label: "carton" },
                { value: "HOUR", label: "heure" },
                { value: "OTHER", label: "—" },
              ]}
            />
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Tarification</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Field
              label="Coût unitaire"
              type="number"
              value={form.cost_price}
              onChange={(v) => update("cost_price", v)}
              hint="Prix d'achat — utilisé pour la valorisation et la marge"
            />
            <Field
              label="Prix de vente"
              type="number"
              value={form.sale_price}
              onChange={(v) => update("sale_price", v)}
              hint="Optionnel — utilisé pour la marge sur les ventes directes"
            />
            <Field
              label="TVA (%)"
              type="number"
              value={form.tax_rate}
              onChange={(v) => update("tax_rate", v)}
            />
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Seuils de stock</CardTitle>
          <CardDescription>
            Une alerte de réapprovisionnement est déclenchée quand la quantité passe sous le seuil minimum.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Field
              label="Stock minimum"
              type="number"
              value={form.min_stock}
              onChange={(v) => update("min_stock", v)}
            />
            <Field
              label="Quantité de réapprovisionnement"
              type="number"
              value={form.reorder_qty}
              onChange={(v) => update("reorder_qty", v)}
            />
          </div>
        </CardContent>
      </Card>

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>Annuler</Button>
        <Button variant="primary" onClick={handleSubmit} disabled={create.isPending}>
          <Save className="mr-2 h-4 w-4" />
          Enregistrer l'article
        </Button>
      </div>
    </main>
  );
}

function Field({
  label,
  value,
  onChange,
  required,
  type = "text",
  placeholder,
  hint,
  maxLength,
}: {
  label: string;
  value: string;
  onChange: (v: string) => void;
  required?: boolean;
  type?: string;
  placeholder?: string;
  hint?: string;
  maxLength?: number;
}) {
  return (
    <div>
      <label className="mb-2 block text-sm font-medium text-ink-700">
        {label}
        {required && <span className="ml-1 text-ruby-700">*</span>}
      </label>
      <input
        type={type}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder={placeholder}
        required={required}
        maxLength={maxLength}
        className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
      />
      {hint && <p className="mt-1 text-xs text-ink-500">{hint}</p>}
    </div>
  );
}

function SelectField({
  label,
  value,
  onChange,
  options,
}: {
  label: string;
  value: string;
  onChange: (v: string) => void;
  options: Array<{ value: string; label: string }>;
}) {
  return (
    <div>
      <label className="mb-2 block text-sm font-medium text-ink-700">{label}</label>
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
      >
        {options.map((o) => (
          <option key={o.value} value={o.value}>{o.label}</option>
        ))}
      </select>
    </div>
  );
}
