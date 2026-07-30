"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useCreateSupplier } from "@/features/purchasing/hooks";
import { Plus, Building2, Mail, Phone, FileText } from "lucide-react";

export function NewSupplierPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const router = useRouter();
  const create = useCreateSupplier();

  const [form, setForm] = React.useState({
    code: "",
    name: "",
    legal_name: "",
    tax_id: "",
    contact_name: "",
    email: "",
    phone: "",
    payment_terms_days: "30",
    currency: "EUR",
    notes: "",
  });

  const handleSubmit = async () => {
    if (!form.code || !form.name) {
      alert("Le code et le nom sont obligatoires.");
      return;
    }
    const result = await create.mutateAsync({
      establishment_id: establishmentId,
      code: form.code,
      name: form.name,
      legal_name: form.legal_name || null,
      tax_id: form.tax_id || null,
      contact_name: form.contact_name || null,
      email: form.email || null,
      phone: form.phone || null,
      payment_terms_days: Number(form.payment_terms_days),
      currency: form.currency,
      notes: form.notes || null,
    });
    router.push(`/purchasing/suppliers/${result.id}`);
  };

  const update = (field: keyof typeof form, value: string) =>
    setForm((f) => ({ ...f, [field]: value }));

  return (
    <main className="mx-auto max-w-3xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Fournisseurs", href: "/purchasing/suppliers" },
          { label: "Nouveau" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Nouveau fournisseur"
        description="Les fournisseurs réguliers avec leurs conditions de paiement et leur devise."
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Identification</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Field
              label="Code"
              required
              value={form.code}
              onChange={(v) => update("code", v)}
              placeholder="ex: METRO-FR"
            />
            <Field
              label="Raison sociale"
              required
              value={form.name}
              onChange={(v) => update("name", v)}
              placeholder="ex: Metro Cash & Carry"
            />
            <Field
              label="Nom légal"
              value={form.legal_name}
              onChange={(v) => update("legal_name", v)}
            />
            <Field
              label="N° TVA / SIRET"
              value={form.tax_id}
              onChange={(v) => update("tax_id", v)}
            />
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Contact</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Field
              label="Nom du contact"
              value={form.contact_name}
              onChange={(v) => update("contact_name", v)}
            />
            <Field
              label="Email"
              type="email"
              value={form.email}
              onChange={(v) => update("email", v)}
            />
            <Field
              label="Téléphone"
              value={form.phone}
              onChange={(v) => update("phone", v)}
            />
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Conditions commerciales</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Field
              label="Délai de paiement (jours)"
              type="number"
              value={form.payment_terms_days}
              onChange={(v) => update("payment_terms_days", v)}
            />
            <Field
              label="Devise"
              value={form.currency}
              onChange={(v) => update("currency", v.toUpperCase())}
              maxLength={3}
            />
            <div className="flex items-end">
              <p className="text-xs text-ink-500">
                La devise permet d'anticiper les conversions monétaires dans les rapports.
              </p>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Notes</CardTitle>
        </CardHeader>
        <CardContent>
          <textarea
            value={form.notes}
            onChange={(e) => update("notes", e.target.value)}
            rows={3}
            placeholder="Conditions particulières, historique, contacts techniques, …"
            className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
          />
        </CardContent>
      </Card>

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={() => router.back()}>Annuler</Button>
        <Button variant="primary" onClick={handleSubmit} disabled={create.isPending}>
          <Plus className="mr-2 h-4 w-4" />
          Créer le fournisseur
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
