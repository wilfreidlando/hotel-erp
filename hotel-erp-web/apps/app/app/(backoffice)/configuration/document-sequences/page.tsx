"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { ArrowLeft, FileText, Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input, Select } from "@/components/ui/input";
import { useDocumentSequences } from "@/hooks/queries/use-document-sequences";
import { useCreateDocumentSequence, useDeleteDocumentSequence } from "@/hooks/mutations/use-document-sequence-mutations";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import { formatDate } from "@/lib/utils";
import type { DocumentSequence, DocumentSequence as _ } from "@hotel-erp/domain-types";
// `_` import silences unused warning while keeping type alias for IDE.

const DOCUMENT_TYPES = [
  "invoice",
  "receipt",
  "quote",
  "credit_note",
  "proforma",
  "reservation",
] as const;

const RESET_PERIODS = ["never", "yearly", "monthly"] as const;

export default function DocumentSequencesPage() {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");
  const tDoc = useTranslations("configuration.documentType");
  const tReset = useTranslations("configuration.resetPeriod");

  const { data, isLoading, error } = useDocumentSequences();
  const remove = useDeleteDocumentSequence();
  const create = useCreateDocumentSequence();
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
              {t("sections.documentSequences.title")}
            </h1>
            <p className="text-sm text-gray-500">{t("sections.documentSequences.subtitle")}</p>
          </div>
        </div>
        <Button onClick={() => setShowNew((s) => !s)}>
          <Plus className="h-4 w-4" />
          {t("sections.documentSequences.new")}
        </Button>
      </div>

      {showNew && (
        <NewSequenceForm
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
          icon={FileText}
          title={t("sections.documentSequences.empty")}
          action={
            <Button onClick={() => setShowNew(true)}>
              <Plus className="h-4 w-4" />
              {t("sections.documentSequences.new")}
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
                    <th className="px-4 py-3 font-medium">Type</th>
                    <th className="px-4 py-3 font-medium">Préfixe</th>
                    <th className="px-4 py-3 font-medium">Suffixe</th>
                    <th className="px-4 py-3 font-medium">Compteur</th>
                    <th className="px-4 py-3 font-medium">Réinit.</th>
                    <th className="px-4 py-3 font-medium">{tc("status")}</th>
                    <th className="px-4 py-3 font-medium">{tc("actions")}</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((s) => (
                    <tr key={s.id} className="border-b last:border-b-0 hover:bg-gray-50">
                      <td className="px-4 py-3 font-medium text-gray-900">
                        {tDoc(s.document_type as never)}
                      </td>
                      <td className="px-4 py-3 font-mono text-xs">{s.prefix || "—"}</td>
                      <td className="px-4 py-3 font-mono text-xs">{s.suffix || "—"}</td>
                      <td className="px-4 py-3 font-mono text-xs">
                        {String(s.next_value).padStart(s.padding, "0")}
                      </td>
                      <td className="px-4 py-3 text-gray-700">
                        {tReset(s.reset_period as never)}
                      </td>
                      <td className="px-4 py-3">
                        <Badge variant={s.is_active ? "active" : "draft"}>
                          {s.is_active ? tc("active") : tc("inactive")}
                        </Badge>
                      </td>
                      <td className="px-4 py-3">
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => setConfirmId(s.id)}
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
        title="Supprimer cette séquence ?"
        description="Cette action est irréversible. Les futurs documents perdront leur numérotation."
        confirmLabel={tc("delete")}
        loading={remove.isPending}
      />
    </div>
  );
}

interface NewSequenceFormProps {
  establishments: Array<{ id: string; name: string }>;
  onCancel: () => void;
  onCreate: (input: {
    establishment_id: string;
    document_type: DocumentSequence["document_type"];
    prefix: string;
    suffix?: string | null;
    next_value?: number;
    padding: number;
    reset_period: DocumentSequence["reset_period"];
    is_active?: boolean;
  }) => Promise<void>;
  loading: boolean;
}

function NewSequenceForm({ establishments, onCancel, onCreate, loading }: NewSequenceFormProps) {
  const t = useTranslations("configuration");
  const tDoc = useTranslations("configuration.documentType");
  const tReset = useTranslations("configuration.resetPeriod");
  const tc = useTranslations("common");

  const [establishmentId, setEstablishmentId] = React.useState(establishments[0]?.id ?? "");
  const [documentType, setDocumentType] = React.useState<DocumentSequence["document_type"]>("invoice");
  const [prefix, setPrefix] = React.useState("");
  const [suffix, setSuffix] = React.useState("");
  const [nextValue, setNextValue] = React.useState(1);
  const [padding, setPadding] = React.useState(6);
  const [resetPeriod, setResetPeriod] = React.useState<DocumentSequence["reset_period"]>("yearly");

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!establishmentId) return;
    await onCreate({
      establishment_id: establishmentId,
      document_type: documentType,
      prefix,
      suffix: suffix || null,
      next_value: nextValue,
      padding,
      reset_period: resetPeriod,
      is_active: true,
    });
  };

  return (
    <form onSubmit={submit} aria-label={t("sections.documentSequences.new")}>
      <Card>
        <CardContent className="pt-5">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
              label={t("documentSequenceForm.establishment_id")}
              htmlFor="establishment_id"
              required
            >
              <Select
                id="establishment_id"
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
            <Field
              label={t("documentSequenceForm.document_type")}
              htmlFor="document_type"
              required
            >
              <Select
                id="document_type"
                value={documentType}
                onChange={(e) => setDocumentType(e.target.value as DocumentSequence["document_type"])}
              >
                {DOCUMENT_TYPES.map((d) => (
                  <option key={d} value={d}>
                    {tDoc(d)}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label={t("documentSequenceForm.prefix")} htmlFor="prefix" required>
              <Input
                id="prefix"
                value={prefix}
                onChange={(e) => setPrefix(e.target.value)}
                placeholder="INV-"
                required
              />
            </Field>
            <Field label={t("documentSequenceForm.suffix")} htmlFor="suffix">
              <Input
                id="suffix"
                value={suffix}
                onChange={(e) => setSuffix(e.target.value)}
                placeholder="-A"
              />
            </Field>
            <Field label={t("documentSequenceForm.next_value")} htmlFor="next_value">
              <Input
                id="next_value"
                type="number"
                min={1}
                value={nextValue}
                onChange={(e) => setNextValue(parseInt(e.target.value, 10) || 1)}
              />
            </Field>
            <Field label={t("documentSequenceForm.padding")} htmlFor="padding">
              <Input
                id="padding"
                type="number"
                min={1}
                max={12}
                value={padding}
                onChange={(e) => setPadding(parseInt(e.target.value, 10) || 1)}
              />
            </Field>
            <Field
              label={t("documentSequenceForm.reset_period")}
              htmlFor="reset_period"
              className="sm:col-span-2"
            >
              <Select
                id="reset_period"
                value={resetPeriod}
                onChange={(e) => setResetPeriod(e.target.value as DocumentSequence["reset_period"])}
              >
                {RESET_PERIODS.map((p) => (
                  <option key={p} value={p}>
                    {tReset(p)}
                  </option>
                ))}
              </Select>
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
