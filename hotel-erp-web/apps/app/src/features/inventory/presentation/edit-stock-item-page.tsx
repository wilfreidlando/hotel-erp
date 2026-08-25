"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Tooltip,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { HelpCircle, Save, Archive, ArchiveRestore, Pencil } from "lucide-react";
import {
  useStockItem, useUpdateStockItem, useArchiveStockItem, useRestoreStockItem,
  useStockWarehouses, useStockItemCategories,
} from "../hooks";
import { StockItemImages } from "./stock-item-images";
import { ConfirmDialog } from "@/presentation/primitives";
import {
  STOCK_ITEM_KIND_OPTIONS, STOCK_UNIT_OPTIONS,
  VALUATION_METHOD_OPTIONS,
} from "../schemas/inventory.schema";
import type { UUID, StockItem } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

interface FormState {
  sku: string;
  name: string;
  description: string;
  kind: StockItem["kind"];
  unit: StockItem["unit"];
  cost_price: string;
  sale_price: string;
  tax_rate: string;
  min_stock: string;
  max_stock: string;
  reorder_qty: string;
  barcode: string;
  default_warehouse_id: string;
  category_id: string;
  valuation_method: StockItem["valuation_method"];
  is_perishable: boolean;
  track_lots: boolean;
  is_active: boolean;
}

function fromItem(item: StockItem): FormState {
  return {
    sku: item.sku,
    name: item.name,
    description: item.description ?? "",
    kind: item.kind,
    unit: item.unit,
    cost_price: item.cost_price ?? "0",
    sale_price: item.sale_price ?? "",
    tax_rate: item.tax_rate ?? "0",
    min_stock: item.min_stock ?? "0",
    max_stock: item.max_stock ?? "",
    reorder_qty: item.reorder_qty ?? "0",
    barcode: item.barcode ?? "",
    default_warehouse_id: item.default_warehouse_id ?? "",
    category_id: item.category_id ?? "",
    valuation_method: item.valuation_method,
    is_perishable: item.is_perishable,
    track_lots: item.track_lots,
    is_active: item.is_active,
  };
}

export function EditStockItemPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const toast = useToast();
  const item = useStockItem(id);
  const update = useUpdateStockItem(id);
  const archive = useArchiveStockItem();
  const restore = useRestoreStockItem();
  const warehouses = useStockWarehouses({ establishment_id: session?.establishmentId ?? "" });
  const categories = useStockItemCategories(session?.establishmentId ?? "");

  const [confirmArchive, setConfirmArchive] = React.useState(false);
  const [confirmRestore, setConfirmRestore] = React.useState(false);
  const [form, setForm] = React.useState<FormState | null>(null);

  // Hydrate the form when the item is loaded.
  React.useEffect(() => {
    if (!item.data) return;
    if (form) return;
    setForm(fromItem(item.data));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [item.data?.id]);

  const updateField = <K extends keyof FormState>(field: K, value: FormState[K]) =>
    setForm((f) => (f ? { ...f, [field]: value } : f));

  const handleSubmit = async () => {
    if (!form) return;
    if (!form.sku || !form.name) {
      toast.error("SKU et nom sont obligatoires.");
      return;
    }
    try {
      await update.mutateAsync({
        sku: form.sku,
        name: form.name,
        description: form.description || null,
        kind: form.kind,
        unit: form.unit,
        cost_price: form.cost_price,
        sale_price: form.sale_price || null,
        tax_rate: form.tax_rate,
        min_stock: form.min_stock,
        max_stock: form.max_stock || null,
        reorder_qty: form.reorder_qty,
        barcode: form.barcode || null,
        default_warehouse_id: form.default_warehouse_id || null,
        category_id: form.category_id || null,
        valuation_method: form.valuation_method,
        is_perishable: form.is_perishable,
        track_lots: form.track_lots,
        is_active: form.is_active,
      });
      router.push(`/inventory/items/${id}`);
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  if (item.isLoading) {
    return (
      <div className="space-y-6 max-w-4xl">
        <p className="text-sm text-ink-500">Chargement…</p>
      </div>
    );
  }

  if (!item.data) {
    return (
      <div className="space-y-6 max-w-4xl">
        <Card>
          <CardContent>
            <p className="text-sm italic text-ink-500">Article introuvable.</p>
            <Link href="/inventory/items">
              <Button variant="outline" className="mt-4">Retour à la liste</Button>
            </Link>
          </CardContent>
        </Card>
      </div>
    );
  }

  if (!form) {
    return (
      <div className="space-y-6 max-w-4xl">
        <p className="text-sm text-ink-500">Chargement…</p>
      </div>
    );
  }

  return (
    <div className="space-y-6 max-w-4xl">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Articles", href: "/inventory/items" },
          { label: item.data.name, href: `/inventory/items/${id}` },
          { label: "Modifier" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title={item.data.name}
        description={`Modifier l'article — SKU ${item.data.sku}`}
        actions={
          <div className="flex flex-wrap items-center gap-2">
            {item.data.is_active ? (
              <Button variant="outline" onClick={() => setConfirmArchive(true)}>
                <Archive className="mr-2 h-4 w-4" />
                Archiver
              </Button>
            ) : (
              <Button variant="outline" onClick={() => setConfirmRestore(true)}>
                <ArchiveRestore className="mr-2 h-4 w-4" />
                Réactiver
              </Button>
            )}
            <Button
              variant="primary"
              onClick={handleSubmit}
              disabled={update.isPending}
              isLoading={update.isPending}
            >
              <Save className="mr-2 h-4 w-4" />
              Enregistrer
            </Button>
          </div>
        }
      />

      {!item.data.is_active && (
        <Card className="mb-6 border-l-4 border-l-amber-500 bg-amber-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <Archive className="h-5 w-5 text-amber-700" />
              <div>
                <p className="font-medium text-amber-900">Article archivé</p>
                <p className="text-sm text-amber-700">
                  Cet article n'apparaît plus dans les listes actives. Réactivez-le pour le réutiliser.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Identification</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Field
              label="SKU"
              required
              value={form.sku}
              onChange={(v) => updateField("sku", v)}
            />
            <Field
              label="Code-barres"
              value={form.barcode}
              onChange={(v) => updateField("barcode", v)}
            />
          </div>
          <Field
            label="Nom"
            required
            value={form.name}
            onChange={(v) => updateField("name", v)}
          />
          <Field
            label="Description"
            value={form.description}
            onChange={(v) => updateField("description", v)}
          />
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Classification & entrepôt</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SelectField
              label="Catégorie"
              value={form.kind}
              onChange={(v) => updateField("kind", v as FormState["kind"])}
              options={STOCK_ITEM_KIND_OPTIONS as unknown as Array<{ value: string; label: string }>}
            />
            <SelectField
              label="Unité"
              value={form.unit}
              onChange={(v) => updateField("unit", v as FormState["unit"])}
              options={STOCK_UNIT_OPTIONS as unknown as Array<{ value: string; label: string }>}
            />
          </div>
          <div>
            <label className="mb-2 block text-sm font-medium text-ink-700">
              Entrepôt par défaut
            </label>
            <select
              value={form.default_warehouse_id}
              onChange={(e) => updateField("default_warehouse_id", e.target.value)}
              className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
            >
              <option value="">— Aucun —</option>
              {warehouses.data?.data?.map((wh) => (
                <option key={wh.id} value={wh.id}>
                  {wh.name}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="mb-2 block text-sm font-medium text-ink-700">
              Catégorie (optionnel)
            </label>
            <select
              value={form.category_id}
              onChange={(e) => updateField("category_id", e.target.value)}
              className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
            >
              <option value="">— Aucune —</option>
              {(categories.data?.data ?? []).map((c) => (
                <option key={c.id} value={c.id}>
                  {c.parent_id ? `↳ ${c.name}` : c.name}
                </option>
              ))}
            </select>
          </div>
          <SelectField
            label="Méthode de valorisation"
            value={form.valuation_method}
            onChange={(v) => updateField("valuation_method", v as FormState["valuation_method"])}
            options={VALUATION_METHOD_OPTIONS as unknown as Array<{ value: string; label: string }>}
            tooltip="Algorithme utilisé pour valoriser le stock moyen. AVG_COST = coût moyen pondéré, recalculé à chaque PURCHASE_RECEIPT. FIFO / LIFO = traçabilité par lot (V2)."
          />
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <ToggleField
              label="Périssable"
              description="Suivi de la date de péremption."
              value={form.is_perishable}
              onChange={(v) => updateField("is_perishable", v)}
              tooltip="Active le suivi de la date de péremption par lot. Les mouvements peuvent préciser une date d'expiration. Une alerte est levée à l'approche de la péremption."
            />
            <ToggleField
              label="Suivi par lot"
              description="Référence et traçabilité par lot (HACCP)."
              value={form.track_lots}
              onChange={(v) => updateField("track_lots", v)}
              tooltip="Chaque entrée est tracée par numéro de lot. Les sorties sont imputées au lot le plus ancien d'abord (FEFO). Recommandé pour les denrées périssables et la conformité HACCP."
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
              onChange={(v) => updateField("cost_price", v)}
              hint="Prix d'achat — utilisé pour la valorisation et la marge"
            />
            <Field
              label="Prix de vente"
              type="number"
              value={form.sale_price}
              onChange={(v) => updateField("sale_price", v)}
              hint="Optionnel — utilisé pour la marge sur les ventes directes"
            />
            <Field
              label="TVA"
              type="number"
              value={form.tax_rate}
              onChange={(v) => updateField("tax_rate", v)}
              hint="Taux entre 0 et 1 (0,20 = 20%)"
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
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Field
              label="Stock minimum"
              type="number"
              value={form.min_stock}
              onChange={(v) => updateField("min_stock", v)}
            />
            <Field
              label="Stock maximum"
              type="number"
              value={form.max_stock}
              onChange={(v) => updateField("max_stock", v)}
              hint="Optionnel — capacité cible"
            />
            <Field
              label="Quantité de réapprovisionnement"
              type="number"
              value={form.reorder_qty}
              onChange={(v) => updateField("reorder_qty", v)}
              hint="Quantité suggérée par le réappro automatique (alerte seuil bas)."
            />
          </div>
        </CardContent>
      </Card>

      <StockItemImages itemId={id} />

      <ConfirmDialog
        open={confirmArchive}
        title="Archiver cet article ?"
        description="Il n'apparaîtra plus dans les listes actives ni dans les nouveaux mouvements. Son historique reste conservé et l'article peut être réactivé à tout moment."
        confirmLabel="Archiver"
        variant="destructive"
        loading={archive.isPending}
        onConfirm={async () => {
          try {
            await archive.mutateAsync(id);
            setConfirmArchive(false);
            router.push("/inventory/items");
          } catch (err) {
            toast.error(friendlyApiMessage(err));
          }
        }}
        onClose={() => setConfirmArchive(false)}
      />

      <ConfirmDialog
        open={confirmRestore}
        title="Réactiver cet article ?"
        description="Il sera de nouveau disponible dans le catalogue."
        confirmLabel="Réactiver"
        loading={restore.isPending}
        onConfirm={async () => {
          try {
            await restore.mutateAsync(id);
            setConfirmRestore(false);
          } catch (err) {
            toast.error(friendlyApiMessage(err));
          }
        }}
        onClose={() => setConfirmRestore(false)}
      />
    </div>
  );
}

function Field({
  label,
  value,
  onChange,
  required,
  type = "text",
  hint,
  children,
  tooltip,
}: {
  label: string;
  value: string;
  onChange: (v: string) => void;
  required?: boolean;
  type?: string;
  hint?: string;
  children?: React.ReactNode;
  tooltip?: string;
}) {
  return (
    <div>
      <label className="mb-2 flex items-center gap-1.5 text-sm font-medium text-ink-700">
        {label}
        {required && <span className="text-ruby-700">*</span>}
        {tooltip && (
          <Tooltip description={tooltip} side="right">
            <HelpCircle className="h-3.5 w-3.5 text-ink-400" />
          </Tooltip>
        )}
      </label>
      {children ?? (
        <input
          type={type}
          value={value}
          onChange={(e) => onChange(e.target.value)}
          required={required}
          className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
        />
      )}
      {hint && <p className="mt-1 text-xs text-ink-500">{hint}</p>}
    </div>
  );
}

function SelectField({
  label,
  value,
  onChange,
  options,
  tooltip,
}: {
  label: string;
  value: string;
  onChange: (v: string) => void;
  options: Array<{ value: string; label: string }>;
  tooltip?: string;
}) {
  return (
    <div>
      <label className="mb-2 flex items-center gap-1.5 text-sm font-medium text-ink-700">
        {label}
        {tooltip && (
          <Tooltip description={tooltip} side="right">
            <HelpCircle className="h-3.5 w-3.5 text-ink-400" />
          </Tooltip>
        )}
      </label>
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

function ToggleField({
  label,
  description,
  value,
  onChange,
  tooltip,
}: {
  label: string;
  description?: string;
  value: boolean;
  onChange: (v: boolean) => void;
  tooltip?: string;
}) {
  return (
    <div className="flex items-start justify-between rounded-md border border-ink-100 px-3 py-2">
      <div className="min-w-0 flex-1 pr-3">
        <p className="flex items-center gap-1.5 text-sm font-medium text-ink-900">
          {label}
          {tooltip && (
            <Tooltip description={tooltip} side="right">
              <HelpCircle className="h-3.5 w-3.5 text-ink-400" />
            </Tooltip>
          )}
        </p>
        {description && <p className="text-xs text-ink-500">{description}</p>}
      </div>
      <button
        type="button"
        role="switch"
        aria-checked={value}
        onClick={() => onChange(!value)}
        className={`relative h-6 w-11 shrink-0 rounded-full transition-colors ${
          value ? "bg-ink-900" : "bg-ink-200"
        }`}
      >
        <span
          className={`absolute top-0.5 h-5 w-5 rounded-full bg-canvas transition-transform ${
            value ? "translate-x-5" : "translate-x-0.5"
          }`}
        />
      </button>
    </div>
  );
}