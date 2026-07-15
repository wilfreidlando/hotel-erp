"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { ArrowLeft, Pencil, Pause, Play, Archive, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { TerminalStatusBadge } from "@/components/terminals";
import { useEstablishment } from "@/hooks/queries/use-establishments";
import { useDepartments } from "@/hooks/queries/use-departments";
import { useTerminals } from "@/hooks/queries/use-terminals";
import {
  useActivateEstablishment,
  useArchiveEstablishment,
  useDeleteEstablishment,
  usePauseEstablishment,
} from "@/hooks/mutations/use-establishment-mutations";
import { formatDate, formatDateTime } from "@/lib/utils";
import type { EstablishmentStatus } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<EstablishmentStatus, "draft" | "active" | "paused" | "archived"> = {
  draft: "draft",
  active: "active",
  paused: "paused",
  archived: "archived",
};

export default function EstablishmentDetailPage() {
  const t = useTranslations("establishment");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { data, isLoading, error } = useEstablishment(params.id);
  const establishment = data?.data;
  const [confirmDelete, setConfirmDelete] = React.useState(false);

  const { data: deptsResult } = useDepartments({ establishment_id: params.id });
  const { data: terminalsResult } = useTerminals({ establishment_id: params.id });

  const activate = useActivateEstablishment();
  const pause = usePauseEstablishment();
  const archive = useArchiveEstablishment();
  const remove = useDeleteEstablishment();

  if (isLoading) {
    return (
      <div className="container-page">
        <PageSpinner />
      </div>
    );
  }
  if (error) {
    return (
      <div className="container-page">
        <EmptyState
          variant="error"
          title={tc("error")}
          description={error.message}
          action={
            <Button onClick={() => router.push("/establishments")}>
              {t("detail.title")}
            </Button>
          }
        />
      </div>
    );
  }
  if (!establishment) return null;

  const departments = deptsResult?.data ?? [];
  const terminals = terminalsResult?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-3">
          <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
            <Link href="/establishments">
              <ArrowLeft className="h-4 w-4" />
            </Link>
          </Button>
          <div>
            <div className="flex items-center gap-2">
              <h1 className="text-2xl font-semibold text-gray-900">{establishment.name}</h1>
              <Badge variant={STATUS_VARIANT[establishment.status]}>
                {t(`status.${establishment.status}`)}
              </Badge>
            </div>
            {establishment.legal_name && (
              <p className="mt-0.5 text-sm text-gray-500">{establishment.legal_name}</p>
            )}
          </div>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button asChild variant="outline">
            <Link href={`/establishments/${establishment.id}/edit`}>
              <Pencil className="h-4 w-4" />
              {t("detail.actions.edit")}
            </Link>
          </Button>
          {establishment.status !== "active" && (
            <Button
              variant="primary"
              isLoading={activate.isPending}
              onClick={() => activate.mutate(establishment.id)}
            >
              <Play className="h-4 w-4" />
              {t("detail.actions.activate")}
            </Button>
          )}
          {establishment.status === "active" && (
            <Button
              variant="outline"
              isLoading={pause.isPending}
              onClick={() => pause.mutate(establishment.id)}
            >
              <Pause className="h-4 w-4" />
              {t("detail.actions.pause")}
            </Button>
          )}
          {establishment.status !== "archived" && (
            <Button
              variant="ghost"
              isLoading={archive.isPending}
              onClick={() => archive.mutate(establishment.id)}
            >
              <Archive className="h-4 w-4" />
              {t("detail.actions.archive")}
            </Button>
          )}
          <Button variant="danger" onClick={() => setConfirmDelete(true)}>
            <Trash2 className="h-4 w-4" />
            {t("detail.actions.delete")}
          </Button>
        </div>
      </div>

      <div className="grid gap-4 md:grid-cols-3">
        <Card className="md:col-span-2">
          <CardHeader>
            <CardTitle>{t("detail.tabs.overview")}</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <Row label="Pays" value={establishment.country_code} />
              <Row label="Devise" value={establishment.currency} />
              <Row label="Fuseau horaire" value={establishment.timezone} />
              <Row
                label="Classement"
                value={establishment.star_rating ? `${establishment.star_rating}★` : "—"}
              />
              <Row label="Check-in" value={establishment.check_in_time} />
              <Row label="Check-out" value={establishment.check_out_time} />
              <Row label="ID fiscal" value={establishment.tax_id ?? "—"} />
              <Row label="Catégorie" value={establishment.category ?? "—"} />
              {establishment.address && (
                <Row
                  label="Adresse"
                  value={[
                    establishment.address.street,
                    establishment.address.postal_code,
                    establishment.address.city,
                    establishment.address.country,
                  ]
                    .filter(Boolean)
                    .join(", ")}
                  className="sm:col-span-2"
                />
              )}
              <Row label="Créé le" value={formatDateTime(establishment.created_at)} />
              <Row label="Mis à jour" value={formatDateTime(establishment.updated_at)} />
            </dl>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{t("detail.tabs.departments")}</CardTitle>
          </CardHeader>
          <CardContent>
            {departments.length === 0 ? (
              <p className="text-sm text-gray-500">—</p>
            ) : (
              <ul className="space-y-1.5 text-sm">
                {departments.slice(0, 8).map((d) => (
                  <li key={d.id} className="flex items-center justify-between">
                    <span className="font-medium text-gray-900">{d.name}</span>
                    <span className="text-xs text-gray-500">{d.code}</span>
                  </li>
                ))}
                {departments.length > 8 && (
                  <li className="text-xs text-gray-500">
                    +{departments.length - 8} autres
                  </li>
                )}
              </ul>
            )}
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{t("detail.tabs.terminals")}</CardTitle>
        </CardHeader>
        <CardContent>
          {terminals.length === 0 ? (
            <p className="text-sm text-gray-500">—</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b text-left text-xs uppercase text-gray-500">
                    <th className="py-2 pr-4 font-medium">Nom</th>
                    <th className="py-2 pr-4 font-medium">Type</th>
                    <th className="py-2 pr-4 font-medium">Plateforme</th>
                    <th className="py-2 pr-4 font-medium">Version</th>
                    <th className="py-2 pr-4 font-medium">Statut</th>
                    <th className="py-2 font-medium">Vu</th>
                  </tr>
                </thead>
                <tbody>
                  {terminals.map((term) => (
                    <tr key={term.id} className="border-b last:border-b-0">
                      <td className="py-2 pr-4 font-medium text-gray-900">{term.name}</td>
                      <td className="py-2 pr-4">{term.type}</td>
                      <td className="py-2 pr-4">{term.platform ?? "—"}</td>
                      <td className="py-2 pr-4">{term.app_version ?? "—"}</td>
                      <td className="py-2 pr-4">
                        <TerminalStatusBadge status={term.status} />
                      </td>
                      <td className="py-2 text-gray-500">
                        {term.last_seen_at ? formatDate(term.last_seen_at) : "—"}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </CardContent>
      </Card>

      <ConfirmDialog
        open={confirmDelete}
        onClose={() => setConfirmDelete(false)}
        onConfirm={async () => {
          await remove.mutateAsync(establishment.id);
          setConfirmDelete(false);
          router.push("/establishments");
        }}
        title={t("detail.delete.title")}
        description={t("detail.delete.message")}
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
