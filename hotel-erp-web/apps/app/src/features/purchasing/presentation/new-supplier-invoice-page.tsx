"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useCreateSupplierInvoice } from "@/features/purchasing/hooks";
import { useSuppliersQuery } from "@/features/purchasing/hooks";
import { Receipt, Save } from "lucide-react";
import { formatCurrency } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";

export function NewSupplierInvoicePage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const router = useRouter();
  const create = useCreateSupplierInvoice();
  const suppliers = useSuppliersQuery({ establishment_id: establishmentId });
  const fx = useCurrencyConversion();

  const [form, setForm] = React.useState({
    supplier_id: "",
    po_id: "",
    invoice_number: "",
    invoice_date: new Date().toISOString().slice(0, 10),
    due_date: "",
    subtotal: "0",
    tax_total: "0",
    total: "0",
    currency: "",
  });

  // La devise du fournisseur suit celle de l'établissement tant que
  // l'opérateur ne l'a pas modifiée explicitement (facture en devise
  // étrangère, cas réel en achat international).
  const [currencyTouched, setCurrencyTouched] = React.useState(false);
  React.useEffect(() => {
    if (!currencyTouched && fx.base) {
      setForm((f) => ({ ...f, currency: fx.base }));
    }
  }, [fx.base, currencyTouched]);

  const handleSubmit = async () => {
    if (!form.supplier_id || !form.invoice_number || !form.due_date) {
      alert("Fournisseur, n° de facture et échéance sont obligatoires.");
      return;
    }
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      supplier_id: form.supplier_id,
      po_id: form.po_id || null,
      invoice_number: form.invoice_number,
      invoice_date: form.invoice_date,
      due_date: form.due_date,
      subtotal: form.subtotal,
      tax_total: form.tax_total,
      total: form.total,
      currency: form.currency,
    });
    router.push(`/purchasing/invoices/${result.id}`);
  };

  const update = (field: keyof typeof form, value: string) =>
    setForm((f) => ({ ...f, [field]: value }));

  const computeTotal = () => {
    const total = (Number(form.subtotal) + Number(form.tax_total)).toFixed(2);
    setForm((f) => ({ ...f, total }));
  };

  return (
    <div className="space-y-6 max-w-3xl">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Factures", href: "/purchasing/invoices" },
          { label: "Nouvelle" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouvelle facture fournisseur"
        description="Saisie d'une facture reçue. Le rapprochement 3-way sera lancé depuis la liste ou le détail."
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Identification</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Fournisseur</label>
              <select
                value={form.supplier_id}
                onChange={(e) => {
                  update("supplier_id", e.target.value);
                  const supplier = suppliers.data?.data?.find((s) => s.id === e.target.value);
                  if (supplier) {
                    setCurrencyTouched(true);
                    setForm((f) => ({ ...f, currency: supplier.currency }));
                  }
                }}
                className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
              >
                <option value="">— Choisir —</option>
                {suppliers.data?.data?.map((s) => (
                  <option key={s.id} value={s.id}>{s.name}</option>
                ))}
              </select>
            </div>
            <Field
              label="N° de facture"
              required
              value={form.invoice_number}
              onChange={(v) => update("invoice_number", v)}
            />
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Dates</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Field
              label="Date de facture"
              type="date"
              value={form.invoice_date}
              onChange={(v) => update("invoice_date", v)}
            />
            <Field
              label="Date d'échéance"
              type="date"
              required
              value={form.due_date}
              onChange={(v) => update("due_date", v)}
            />
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Montants</CardTitle>
          <CardDescription>
            Saisissez le sous-total HT et la TVA. Le total est calculé automatiquement.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Field
              label="Sous-total HT"
              type="number"
              value={form.subtotal}
              onChange={(v) => update("subtotal", v)}
            />
            <Field
              label="TVA"
              type="number"
              value={form.tax_total}
              onChange={(v) => update("tax_total", v)}
            />
            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">Total TTC</label>
              <div className="flex gap-2">
                <Input
                  type="number"
                  value={form.total}
                  onChange={(e) => update("total", e.target.value)}
                  step="0.01"
                />
                <Button onClick={computeTotal} variant="outline" size="sm">
                  Calculer
                </Button>
              </div>
            </div>
          </div>
          <Field
            label="Devise"
            value={form.currency}
            onChange={(v) => {
              setCurrencyTouched(true);
              update("currency", v.toUpperCase());
            }}
            maxLength={3}
          />
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardContent>
          <div className="flex items-center justify-between">
            <span className="text-sm text-ink-500">Total TTC</span>
            <span className="font-display text-2xl text-ink-900">
              {formatCurrency(form.total, form.currency)}
            </span>
          </div>
        </CardContent>
      </Card>

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>Annuler</Button>
        <Button variant="primary" onClick={handleSubmit} disabled={create.isPending}>
          <Save className="mr-2 h-4 w-4" />
          Enregistrer la facture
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
  maxLength,
}: {
  label: string;
  value: string;
  onChange: (v: string) => void;
  required?: boolean;
  type?: string;
  placeholder?: string;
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
    </div>
  );
}
