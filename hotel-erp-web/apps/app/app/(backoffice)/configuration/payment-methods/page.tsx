"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { ArrowLeft, Plus, Wallet, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input, Select } from "@/components/ui/input";
import { usePaymentMethods } from "@/hooks/queries/use-payment-methods";
import { useCreatePaymentMethod, useDeletePaymentMethod } from "@/hooks/mutations/use-payment-method-mutations";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import { formatDate } from "@/lib/utils";
import type { PaymentMethod } from "@hotel-erp/domain-types";

const PAYMENT_TYPES = ["cash", "card", "transfer", "cheque", "voucher", "other"] as const;

export default function PaymentMethodsPage() {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");
  const tType = useTranslations("configuration.paymentType");
  const { data, isLoading, error } = usePaymentMethods();
  const remove = useDeletePaymentMethod();
  const create = useCreatePaymentMethod();
  const { data: estResult } = useEstablishments({ per_page: 200 });
  const establishments = estResult?.data ?? [];

  const [confirmId, setConfirmId] = React.useState<string | null>(null);
  const [showNew, setShowNew] = React.useState(false);

  const items = data?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div className="flex items-center gap-2">
          <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
            <Link href="/configuration">
              <ArrowLeft className="h-4 w-4" />
            </Link>
          </Button>
          <div>
            <h1 className="text-2xl font-semibold text-gray-900">
              {t("sections.paymentMethods.title")}
            </h1>
            <p className="text-sm text-gray-500">{t("sections.paymentMethods.subtitle")}</p>
          </div>
        </div>
        <Button onClick={() => setShowNew((s) => !s)}>
          <Plus className="h-4 w-4" />
          {t("sections.paymentMethods.new")}
        </Button>
      </div>

      {showNew && (
        <NewPaymentMethodForm
          establishments={establishments.map((e) => ({ id: e.id, name: e.name }))}
          onCancel={() => setShowNew(false)}
          onCreate={async (input) => {
            await create.mutateAsync(input as never);
            setShowNew(false);
          }}
          loading={create.isPending}
        />
      )}

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={tc("error")} description={error.message} />
      ) : items.length === 0 ? (
        <EmptyState
          icon={Wallet}
          title={t("sections.paymentMethods.empty")}
          action={
            <Button onClick={() => setShowNew(true)}>
              <Plus className="h-4 w-4" />
              {t("sections.paymentMethods.new")}
            </Button>
          }
        />
      ) : (
        <Card>
          <CardContent className="p-0">
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b text-left text-xs uppercase text-gray-500">
                    <th className="px-4 py-3 font-medium">Code</th>
                    <th className="px-4 py-3 font-medium">{tc("name")}</th>
                    <th className="px-4 py-3 font-medium">Type</th>
                    <th className="px-4 py-3 font-medium">Prestataire</th>
                    <th className="px-4 py-3 font-medium">{tc("status")}</th>
                    <th className="px-4 py-3 font-medium">MAJ</th>
                    <th className="px-4 py-3 font-medium">{tc("actions")}</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((m) => (
                    <tr key={m.id} className="border-b last:border-b-0 hover:bg-gray-50">
                      <td className="px-4 py-3 font-mono text-xs text-gray-700">{m.code}</td>
                      <td className="px-4 py-3 font-medium text-gray-900">{m.name}</td>
                      <td className="px-4 py-3 text-gray-700">
                        {tType(m.type as never)}
                      </td>
                      <td className="px-4 py-3 text-gray-700">{m.provider || "—"}</td>
                      <td className="px-4 py-3">
                        <Badge variant={m.is_active ? "active" : "draft"}>
                          {m.is_active ? tc("active") : tc("inactive")}
                        </Badge>
                      </td>
                      <td className="px-4 py-3 text-gray-500">{formatDate(m.updated_at)}</td>
                      <td className="px-4 py-3">
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => setConfirmId(m.id)}
                          aria-label={tc("delete")}
                        >
                          <Trash2 className="h-4 w-4 text-red-600" />
                        </Button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      )}

      <ConfirmDialog
        open={!!confirmId}
        onClose={() => setConfirmId(null)}
        onConfirm={async () => {
          if (!confirmId) return;
          await remove.mutateAsync(confirmId);
          setConfirmId(null);
        }}
        title="Supprimer ce moyen de paiement ?"
        description="Cette action est irréversible."
        confirmLabel={tc("delete")}
        loading={remove.isPending}
      />
    </div>
  );
}

interface NewPaymentMethodFormProps {
  establishments: Array<{ id: string; name: string }>;
  onCancel: () => void;
  onCreate: (input: {
    establishment_id: string;
    code: string;
    name: string;
    type: PaymentMethod["type"];
    provider?: string | null;
    is_active?: boolean;
  }) => Promise<void>;
  loading: boolean;
}

function NewPaymentMethodForm({
  establishments,
  onCancel,
  onCreate,
  loading,
}: NewPaymentMethodFormProps) {
  const t = useTranslations("configuration");
  const tType = useTranslations("configuration.paymentType");
  const tc = useTranslations("common");

  const [establishmentId, setEstablishmentId] = React.useState(establishments[0]?.id ?? "");
  const [code, setCode] = React.useState("");
  const [name, setName] = React.useState("");
  const [type, setType] = React.useState<PaymentMethod["type"]>("card");
  const [provider, setProvider] = React.useState("");

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!establishmentId || !code || !name) return;
    await onCreate({
      establishment_id: establishmentId,
      code,
      name,
      type,
      provider: provider || null,
      is_active: true,
    });
  };

  return (
    <form onSubmit={submit} aria-label={t("sections.paymentMethods.new")}>
      <Card>
        <CardContent className="pt-5">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
              label={t("paymentMethodForm.establishment_id")}
              htmlFor="pm_establishment_id"
              required
            >
              <Select
                id="pm_establishment_id"
                value={establishmentId}
                onChange={(e) => setEstablishmentId(e.target.value)}
                required
              >
                <option value="">—</option>
                {establishments.map((e) => (
                  <option key={e.id} value={e.id}>
                    {e.name}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label={t("paymentMethodForm.type")} htmlFor="pm_type" required>
              <Select
                id="pm_type"
                value={type}
                onChange={(e) => setType(e.target.value as PaymentMethod["type"])}
              >
                {PAYMENT_TYPES.map((p) => (
                  <option key={p} value={p}>
                    {tType(p)}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label={t("paymentMethodForm.code")} htmlFor="pm_code" required>
              <Input
                id="pm_code"
                value={code}
                onChange={(e) => setCode(e.target.value)}
                required
                placeholder="VISA"
              />
            </Field>
            <Field label={t("paymentMethodForm.name")} htmlFor="pm_name" required>
              <Input
                id="pm_name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                required
                placeholder="Carte Visa"
              />
            </Field>
            <Field
              label={t("paymentMethodForm.provider")}
              htmlFor="pm_provider"
              className="sm:col-span-2"
            >
              <Input
                id="pm_provider"
                value={provider}
                onChange={(e) => setProvider(e.target.value)}
                placeholder="Stripe, Adyen…"
              />
            </Field>
          </div>
        </CardContent>
        <div className="flex items-center justify-end gap-2 border-t border-gray-100 px-5 py-3">
          <Button type="button" variant="outline" onClick={onCancel} disabled={loading}>
            {tc("cancel")}
          </Button>
          <Button type="submit" isLoading={loading}>
            {tc("create")}
          </Button>
        </div>
      </Card>
    </form>
  );
}
