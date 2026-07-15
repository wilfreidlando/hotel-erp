"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { ArrowLeft, Plus, ScrollText, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { usePolicies } from "@/hooks/queries/use-policies";
import { useDeletePolicy } from "@/hooks/mutations/use-policy-mutations";
import { formatDate } from "@/lib/utils";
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

function isValidType(value: string | undefined): value is PolicyType {
  return !!value && (VALID_TYPES as string[]).includes(value);
}

export default function PoliciesTypePage() {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");
  const params = useParams<{ type: string }>();
  const type = params?.type;
  const valid = isValidType(type);
  const { data, isLoading, error } = usePolicies(valid ? type : "cancellation");
  const remove = useDeletePolicy(valid ? type : "cancellation");
  const [confirmId, setConfirmId] = React.useState<string | null>(null);

  if (!valid) {
    return (
      <div className="container-page">
        <EmptyState variant="error" title={tc("error")} description={`Unknown policy type: ${type}`} />
      </div>
    );
  }

  const items = data?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div className="flex items-center gap-2">
          <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
            <Link href="/configuration/policies">
              <ArrowLeft className="h-4 w-4" />
            </Link>
          </Button>
          <div>
            <h1 className="text-2xl font-semibold text-gray-900">
              {t(`policyType.${type}`)}
            </h1>
            <p className="text-sm text-gray-500">
              <code className="text-xs">{type}</code>
            </p>
          </div>
        </div>
        <Button asChild>
          <Link href={`/configuration/policies/${type}/new`}>
            <Plus className="h-4 w-4" />
            {t("sections.policies.new")}
          </Link>
        </Button>
      </div>

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={tc("error")} description={error.message} />
      ) : items.length === 0 ? (
        <EmptyState
          icon={ScrollText}
          title={t("sections.policies.empty")}
          action={
            <Button asChild>
              <Link href={`/configuration/policies/${type}/new`}>
                <Plus className="h-4 w-4" />
                {t("sections.policies.new")}
              </Link>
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
                    <th className="px-4 py-3 font-medium">{tc("code")}</th>
                    <th className="px-4 py-3 font-medium">{tc("name")}</th>
                    <th className="px-4 py-3 font-medium">{t("policyForm.priority")}</th>
                    <th className="px-4 py-3 font-medium">{tc("status")}</th>
                    <th className="px-4 py-3 font-medium">{tc("updatedAt")}</th>
                    <th className="px-4 py-3 font-medium">{tc("actions")}</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((p) => (
                    <tr key={p.id} className="border-b last:border-b-0 hover:bg-gray-50">
                      <td className="px-4 py-3 font-mono text-xs text-gray-700">{p.code}</td>
                      <td className="px-4 py-3">
                        <Link
                          href={`/configuration/policies/${type}/${p.id}`}
                          className="font-medium text-gray-900 hover:text-primary-700"
                        >
                          {p.name}
                        </Link>
                        {p.description && (
                          <p className="mt-0.5 text-xs text-gray-500 line-clamp-1">
                            {p.description}
                          </p>
                        )}
                      </td>
                      <td className="px-4 py-3 text-gray-700">{p.priority}</td>
                      <td className="px-4 py-3">
                        <Badge variant={p.is_active ? "active" : "draft"}>
                          {p.is_active ? tc("active") : tc("inactive")}
                        </Badge>
                      </td>
                      <td className="px-4 py-3 text-gray-500">{formatDate(p.updated_at)}</td>
                      <td className="px-4 py-3">
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => setConfirmId(p.id)}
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
        title="Supprimer cette politique ?"
        description="Cette action est irréversible."
        confirmLabel={tc("delete")}
        loading={remove.isPending}
      />
    </div>
  );
}
