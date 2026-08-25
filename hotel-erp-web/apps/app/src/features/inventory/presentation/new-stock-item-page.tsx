"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Tooltip,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { useCreateStockItem, useStockWarehouses, useStockItemCategories } from "../hooks";
import { StockItemImages } from "./stock-item-images";
import { Save, Package, HelpCircle } from "lucide-react";
import {
  stockItemFormSchema,
  STOCK_ITEM_KIND_OPTIONS, STOCK_UNIT_OPTIONS,
  VALUATION_METHOD_OPTIONS,
} from "../schemas/inventory.schema";

interface FormState {
  sku: string;
  name: string;
  description: string;
  kind: "FOOD" | "BEVERAGE" | "CONSUMABLE" | "SPARE_PART" | "LINEN" | "OTHER";
  unit: "KG" | "G" | "L" | "CL" | "UNIT" | "BOTTLE" | "CASE" | "HOUR" | "OTHER";
  cost_price: string;
  sale_price: string;
  tax_rate: string;
  min_stock: string;
  max_stock: string;
  reorder_qty: string;
  barcode: string;
  default_warehouse_id: string;
  category_id: string;
  valuation_method: "AVG_COST" | "FIFO" | "LIFO" | "STANDARD";
  is_perishable: boolean;
  default_expiry_date: string;
  track_lots: boolean;
}

import { friendlyApiMessage } from "@/presentation/use-api-error";

const INITIAL_FORM: FormState = {
  sku: "",
  name: "",
  description: "",
  kind: "FOOD",
  unit: "UNIT",
  cost_price: "0",
  sale_price: "",
  tax_rate: "0.20",
  min_stock: "0",
  max_stock: "",
  reorder_qty: "0",
  barcode: "",
  default_warehouse_id: "",
  category_id: "",
  valuation_method: "AVG_COST",
  is_perishable: false,
  default_expiry_date: "",
  track_lots: false,
};

export function NewStockItemPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const router = useRouter();
  const searchParams = useSearchParams();
  const presetWarehouse = searchParams.get("warehouse") ?? "";
  const create = useCreateStockItem();
  const toast = useToast();
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const categories = useStockItemCategories(establishmentId);

  const [form, setForm] = React.useState<FormState>(() => ({
    ...INITIAL_FORM,
    default_warehouse_id: presetWarehouse,
  }));
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const update = <K extends keyof FormState>(field: K, value: FormState[K]) =>
    setForm((f) => ({ ...f, [field]: value }));

  const handleSubmit = async () => {
    const parsed = stockItemFormSchema.safeParse(form);
    if (!parsed.success) {
      const errs: Record<string, string> = {};
      parsed.error.issues.forEach((issue) => {
        const key = issue.path.join(".");
        errs[key] = issue.message;
      });
      setErrors(errs);
      toast.error("Formulaire invalide. Vérifiez les champs en rouge.");
      return;
    }
    setErrors({});
    try {
      const result = await create.mutateAsync({
        establishment_id: establishmentId,
        sku: parsed.data.sku,
        name: parsed.data.name,
        description: parsed.data.description || null,
        kind: parsed.data.kind,
        unit: parsed.data.unit,
        cost_price: parsed.data.cost_price.toString(),
        sale_price: parsed.data.sale_price === "" || parsed.data.sale_price === null || parsed.data.sale_price === undefined
          ? null
          : String(parsed.data.sale_price),
        tax_rate: parsed.data.tax_rate.toString(),
        min_stock: parsed.data.min_stock.toString(),
        max_stock: parsed.data.max_stock === "" || parsed.data.max_stock === null || parsed.data.max_stock === undefined
          ? null
          : String(parsed.data.max_stock),
        reorder_qty: parsed.data.reorder_qty.toString(),
        barcode: parsed.data.barcode || null,
        default_warehouse_id: parsed.data.default_warehouse_id || null,
        category_id: parsed.data.category_id || null,
        valuation_method: parsed.data.valuation_method,
        is_perishable: parsed.data.is_perishable,
        default_expiry_date: parsed.data.default_expiry_date || null,
        track_lots: parsed.data.track_lots,
      });
      router.push(`/inventory/items/${result.id}/edit`);
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  return (
    <div className="space-y-6 max-w-4xl">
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
            <Field
              label="SKU"
              required
              tooltip="Référence interne unique par établissement. Apparaît dans toutes les impressions et exports."
              value={form.sku}
              onChange={(v) => update("sku", v)}
              placeholder="ex: BOIS-COCA-33"
              error={errors.sku}
            />
            <Field
              label="Code-barres"
              tooltip="Optionnel. Lu par le scan lors des réceptions (M33)."
              value={form.barcode}
              onChange={(v) => update("barcode", v)}
              error={errors.barcode}
            />
            <div className="md:col-span-2">
              <Field
                label="Nom"
                required
                value={form.name}
                onChange={(v) => update("name", v)}
                placeholder="ex: Coca-Cola 33cl"
                error={errors.name}
              />
            </div>
            <div className="md:col-span-2">
              <Field
                label="Description"
                value={form.description}
                onChange={(v) => update("description", v)}
                error={errors.description}
              />
            </div>
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Classification & entrepôt</CardTitle>
          <CardDescription>
            Catégorisez l'article et choisissez son entrepôt par défaut. Tous
            les champs de cette section sont obligatoires ou fortement
            recommandés.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <SelectField
              label="Catégorie"
              value={form.kind}
              onChange={(v) => update("kind", v as FormState["kind"])}
              options={STOCK_ITEM_KIND_OPTIONS as unknown as Array<{ value: string; label: string }>}
              tooltip="Type d'usage comptable de l'article (alimentation, boisson, consommable…). Influe sur les rapports M32."
            />
            <SelectField
              label="Unité"
              value={form.unit}
              onChange={(v) => update("unit", v as FormState["unit"])}
              options={STOCK_UNIT_OPTIONS as unknown as Array<{ value: string; label: string }>}
              tooltip="Unité physique de gestion (kg, litre, unité, etc.). Doit être cohérente avec les seuils."
            />
            <div>
              <label className="mb-2 flex items-center gap-1.5 text-sm font-medium text-ink-700">
                Entrepôt par défaut
                <Tooltip description="Entrepôt cible par défaut lors d'un transfert ou d'une décrémentation automatique.">
                  <HelpCircle className="h-3.5 w-3.5 text-ink-400" />
                </Tooltip>
              </label>
              <select
                value={form.default_warehouse_id ?? ""}
                onChange={(e) => update("default_warehouse_id", e.target.value)}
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
              <label className="mb-2 flex items-center gap-1.5 text-sm font-medium text-ink-700">
                Catégorie article
                <Tooltip description="Taxonomie interne (2 niveaux max). Gérez vos catégories depuis la page Catégories.">
                  <HelpCircle className="h-3.5 w-3.5 text-ink-400" />
                </Tooltip>
              </label>
              <select
                value={form.category_id ?? ""}
                onChange={(e) => update("category_id", e.target.value)}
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
              onChange={(v) => update("valuation_method", v as FormState["valuation_method"])}
              options={VALUATION_METHOD_OPTIONS as unknown as Array<{ value: string; label: string }>}
              tooltip="V1 ne supporte que le coût moyen pondéré (AVG_COST). Calculé à chaque PURCHASE_RECEIPT."
            />
            <ToggleField
              label="Périssable"
              description="Suivi de la date de péremption par lot (HACCP, restauration)."
              tooltip="Active le suivi de la date de péremption. Chaque nouveau lot créé lors d'une réception demandera une date d'expiration."
              value={form.is_perishable}
              onChange={(v) => update("is_perishable", v)}
            />
            <ToggleField
              label="Suivi par lot"
              description="Référence et traçabilité par lot (HACCP)."
              tooltip="Active la traçabilité unitaire par numéro de lot. Recommandé pour les denrées périssables, les vins, et tout article à DLC/DLUO."
              value={form.track_lots}
              onChange={(v) => update("track_lots", v)}
            />
          </div>
          {form.is_perishable && (
            <div className="mt-4 rounded-md border border-amber-200 bg-amber-50 p-3">
              <Field
                label="Date de péremption par défaut"
                tooltip="Cette date sera proposée par défaut lors de chaque réception. Vous pourrez toujours la modifier à la réception si le lot a une autre DLC."
              >
                <input
                  type="date"
                  value={form.default_expiry_date}
                  onChange={(e) => update("default_expiry_date", e.target.value)}
                  className="mt-1 w-full rounded-md border border-amber-300 bg-canvas px-3 py-2 text-sm"
                />
                <p className="mt-1 text-xs text-amber-700">
                  Astuce : laissez vide pour saisir la date lot par lot au moment de la réception.
                </p>
              </Field>
            </div>
          )}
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
              tooltip="Coût d'achat hors taxes. Le calcul de marge utilise prix de vente HT — coût HT. Mis à jour automatiquement à chaque PURCHASE_RECEIPT."
              error={errors.cost_price}
            />
            <Field
              label="Prix de vente"
              type="number"
              value={form.sale_price}
              onChange={(v) => update("sale_price", v)}
              hint="Optionnel — utilisé pour la marge sur les ventes directes"
              tooltip="Prix de vente HT conseillé. Optionnel : si l'article n'est pas vendu directement (consommable interne), laissez vide."
            />
            <Field
              label="TVA"
              type="number"
              value={form.tax_rate}
              onChange={(v) => update("tax_rate", v)}
              hint="Taux entre 0 et 1 (0,20 = 20%)"
              tooltip="Taux décimal entre 0 et 1. Saisissez 0,1925 pour 19,25 % par exemple."
              error={errors.tax_rate}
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
              onChange={(v) => update("min_stock", v)}
              error={errors.min_stock}
              tooltip="Sous ce seuil, une alerte est levée (évènement StockLevelLow). Affiché en orange sur la fiche article."
            />
            <Field
              label="Stock maximum"
              type="number"
              value={form.max_stock}
              onChange={(v) => update("max_stock", v)}
              hint="Optionnel — capacité cible"
              tooltip="Au-delà, l'article est considéré en sur-stock. Informationnel uniquement (pas d'alerte en V1)."
            />
            <Field
              label="Quantité de réapprovisionnement"
              type="number"
              value={form.reorder_qty}
              onChange={(v) => update("reorder_qty", v)}
              tooltip="Quantité suggérée pour réapprovisionner. Affichée comme recommandation dans la liste 'À réapprovisionner'."
            />
          </div>
        </CardContent>
      </Card>

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>Annuler</Button>
        <Button
          variant="primary"
          onClick={handleSubmit}
          disabled={create.isPending}
          isLoading={create.isPending}
        >
          <Save className="mr-2 h-4 w-4" />
          Enregistrer l'article
        </Button>
      </div>
    </div>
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
  tooltip,
  error,
  maxLength,
  children,
}: {
  label: string;
  value?: string;
  onChange?: (v: string) => void;
  required?: boolean;
  type?: string;
  placeholder?: string;
  hint?: string;
  tooltip?: string;
  error?: string;
  maxLength?: number;
  children?: React.ReactNode;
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
      {children ?? (
        <input
          type={type}
          value={value ?? ""}
          onChange={(e) => onChange?.(e.target.value)}
          placeholder={placeholder}
          required={required}
          maxLength={maxLength}
          className={`w-full rounded-md border px-3 py-2 text-sm ${
            error ? "border-ruby-300" : "border-ink-200"
          }`}
        />
      )}
      {hint && !error && <p className="mt-1 text-xs text-ink-500">{hint}</p>}
      {error && <p className="mt-1 text-xs text-ruby-600">{error}</p>}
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
  options: ReadonlyArray<{ value: string; label: string }>;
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
  tooltip,
  value,
  onChange,
}: {
  label: string;
  description?: string;
  tooltip?: string;
  value: boolean;
  onChange: (v: boolean) => void;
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
        className={`relative h-6 w-11 shrink-0 rounded-full transition-colors duration-200 ease-out ${
          value ? "bg-gold-500" : "bg-canvas border border-ink-300"
        }`}
      >
        <span
          className={`absolute top-0.5 h-5 w-5 transform rounded-full bg-canvas shadow-soft transition-transform duration-200 ${
            value ? "translate-x-5" : "translate-x-0.5"
          }`}
        />
      </button>
    </div>
  );
}