"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { ArrowLeft, Edit, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { PolicyForm } from "@/components/configuration/policy-form";
import { usePolicy } from "@/hooks/queries/use-policies";
import { useDeletePolicy } from "@/hooks/mutations/use-policy-mutations";
import { formatDate, formatDateTime } from "@/lib/utils";
import type { PolicyType } from "@hotel-erp/domain-types";

const VALID_TYPES: PolicyType[] = [
  "cancellation",
  "guarantee",
  "deposit",
  "no_show",
  "child",
  "extra_bed",
  "smoking",
  "pet",
  "tax",
  "service_fee",
  "city_tax",
  "vat",
];

export default function PolicyDetailPage() {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");
  const params = useParams<{ type: string; id: string }>();
  const type = params?.type as PolicyType;
  const id = params?.id;
  const valid = VALID_TYPES.includes(type);
  const { data, isLoading, error } = usePolicy(valid ? type : "cancellation", id);
  const policy = data?.data;
  const remove = useDeletePolicy(valid ? type : "cancellation");
  const [editing, setEditing] = React.useState(false);
  const [confirmDelete, setConfirmDelete] = React.useState(false);

  if (!valid) {
    return (
      <div className="container-page">
        <EmptyState variant="error" title={tc("error")} description={`Type invalide: ${type}`} />
      </div>
    );
  }

  if (isLoading) {
    return (
      <div className="container-page">
        <PageSpinner />
      </div>
    );
  }
  if (error || !policy) {
    return (
      <div className="container-page">
        <EmptyState
          variant="error"
          title={tc("error")}
          description={error?.message ?? "Not found"}
        />
      </div>
    );
  }

  if (editing) {
    return (
      <div className="container-page space-y-6">
        <div className="flex items-center gap-2">
          <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
            <Link href={`/configuration/policies/${type}`}>
              <ArrowLeft className="h-4 w-4" />
            </Link>
          </Button>
          <h1 className="text-2xl font-semibold text-gray-900">
            {tc("edit")} — {policy.name}
          </h1>
        </div>
        <PolicyForm type={type} initial={policy} mode="edit" onSaved={() => setEditing(false)} />
      </div>
    );
  }

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-2">
          <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
            <Link href={`/configuration/policies/${type}`}>
              <ArrowLeft className="h-4 w-4" />
            </Link>
          </Button>
          <div>
            <div className="flex items-center gap-2">
              <h1 className="text-2xl font-semibold text-gray-900">{policy.name}</h1>
              <Badge variant={policy.is_active ? "active" : "draft"}>
                {policy.is_active ? tc("active") : tc("inactive")}
              </Badge>
            </div>
            <p className="mt-0.5 text-sm text-gray-500">
              <code className="font-mono text-xs">{policy.code}</code>
            </p>
          </div>
        </div>
        <div className="flex items-center gap-2">
          <Button variant="outline" onClick={() => setEditing(true)}>
            <Edit className="h-4 w-4" />
            {tc("edit")}
          </Button>
          <Button variant="danger" onClick={() => setConfirmDelete(true)}>
            <Trash2 className="h-4 w-4" />
            {tc("delete")}
          </Button>
        </div>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{t("policyForm.name")}</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Row label={t("policyForm.code")} value={<code className="text-xs">{policy.code}</code>} />
            <Row label={t("policyForm.priority")} value={policy.priority} />
            <Row
              label={t("policyForm.effective_from")}
              value={formatDate(policy.effective_from) || "—"}
            />
            <Row
              label={t("policyForm.effective_to")}
              value={formatDate(policy.effective_to) || "—"}
            />
            <Row
              label={tc("description")}
              value={policy.description || "—"}
              className="sm:col-span-2"
            />
            <Row label="Créé le" value={formatDateTime(policy.created_at)} />
            <Row label="MAJ" value={formatDateTime(policy.updated_at)} />
          </dl>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{t("policyForm.rules")}</CardTitle>
        </CardHeader>
        <CardContent>
          <pre className="overflow-x-auto rounded-md bg-gray-50 p-3 text-xs">
            {JSON.stringify(policy.rules ?? {}, null, 2)}
          </pre>
        </CardContent>
      </Card>

      <ConfirmDialog
        open={confirmDelete}
        onClose={() => setConfirmDelete(false)}
        onConfirm={async () => {
          await remove.mutateAsync(policy.id);
          setConfirmDelete(false);
        }}
        title="Supprimer cette politique ?"
        description="Cette action est irréversible."
        confirmLabel={tc("delete")}
        loading={remove.isPending}
      />
    </div>
  );
}

function Row({
  label,
  value,
  className,
}: {
  label: string;
  value: React.ReactNode;
  className?: string;
}) {
  return (
    <div className={className}>
      <dt className="text-xs uppercase tracking-wide text-gray-500">{label}</dt>
      <dd className="mt-0.5 text-sm text-gray-900">{value}</dd>
    </div>
  );
}
