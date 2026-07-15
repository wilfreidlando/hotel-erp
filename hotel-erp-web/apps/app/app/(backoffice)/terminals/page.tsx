"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Plus, MonitorSmartphone, Ban, Undo2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Card, CardContent } from "@/components/ui/card";
import { Input, Select } from "@/components/ui/input";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { TerminalStatusBadge } from "@/components/terminals";
import { useTerminals } from "@/hooks/queries/use-terminals";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import { useRevokeTerminal } from "@/hooks/mutations/use-terminal-mutations";
import { formatDateTime, truncate } from "@/lib/utils";
import type { Terminal, TerminalStatus } from "@hotel-erp/domain-types";

const STATUSES: TerminalStatus[] = ["active", "revoked", "lost", "decommissioned"];

export default function TerminalsListPage() {
  const t = useTranslations("terminal.list");
  const tc = useTranslations("common");
  const tt = useTranslations("terminal.type");
  const ts = useTranslations("terminal.status");
  const tta = useTranslations("terminal.actions");
  const [status, setStatus] = React.useState<"" | TerminalStatus>("");
  const [establishmentId, setEstablishmentId] = React.useState("");
  const [revokeTarget, setRevokeTarget] = React.useState<Terminal | null>(null);
  const [reason, setReason] = React.useState("");

  const { data: establishmentsResult } = useEstablishments({ per_page: 200 });
  const establishments = establishmentsResult?.data ?? [];

  const { data, isLoading, error } = useTerminals({
    status: status || undefined,
    establishment_id: establishmentId || undefined,
  });
  const revoke = useRevokeTerminal();

  const items = data?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
        </div>
        <Button asChild>
          <Link href="/terminals/new">
            <Plus className="h-4 w-4" />
            {t("new")}
          </Link>
        </Button>
      </div>

      <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
        <div className="flex items-center gap-2">
          <label htmlFor="est-filter" className="text-sm text-gray-600">Établissement:</label>
          <Select
            id="est-filter"
            value={establishmentId}
            onChange={(e) => setEstablishmentId(e.target.value)}
            className="w-56"
          >
            <option value="">{tc("all")}</option>
            {establishments.map((e) => (
              <option key={e.id} value={e.id}>
                {e.name}
              </option>
            ))}
          </Select>
        </div>
        <div className="flex items-center gap-2">
          <label htmlFor="status-filter" className="text-sm text-gray-600">Statut:</label>
          <Select
            id="status-filter"
            value={status}
            onChange={(e) => setStatus(e.target.value as TerminalStatus | "")}
            className="w-40"
          >
            <option value="">{tc("all")}</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {ts(s)}
              </option>
            ))}
          </Select>
        </div>
      </div>

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={tc("error")} description={error.message} />
      ) : items.length === 0 ? (
        <EmptyState
          icon={MonitorSmartphone}
          title={t("empty")}
          action={
            <Button asChild>
              <Link href="/terminals/new">
                <Plus className="h-4 w-4" />
                {t("new")}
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
                    <th className="px-4 py-3 font-medium">Nom</th>
                    <th className="px-4 py-3 font-medium">Type</th>
                    <th className="px-4 py-3 font-medium">Plateforme</th>
                    <th className="px-4 py-3 font-medium">Version</th>
                    <th className="px-4 py-3 font-medium">Statut</th>
                    <th className="px-4 py-3 font-medium">Dernier contact</th>
                    <th className="px-4 py-3 font-medium">{tc("actions")}</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((term) => (
                    <tr
                      key={term.id}
                      className="border-b last:border-b-0 hover:bg-gray-50"
                    >
                      <td className="px-4 py-3 font-medium text-gray-900">
                        <Link
                          href={`/terminals/${term.id}`}
                          className="hover:text-primary-700"
                        >
                          {term.name}
                        </Link>
                      </td>
                      <td className="px-4 py-3 text-gray-700">{truncate(tt(term.type as never) || term.type, 24)}</td>
                      <td className="px-4 py-3 text-gray-700">{term.platform ?? "—"}</td>
                      <td className="px-4 py-3 text-gray-700">{term.app_version ?? "—"}</td>
                      <td className="px-4 py-3">
                        <TerminalStatusBadge status={term.status} />
                      </td>
                      <td className="px-4 py-3 text-gray-500">
                        {term.last_seen_at ? formatDateTime(term.last_seen_at) : "—"}
                      </td>
                      <td className="px-4 py-3">
                        {term.status === "active" ? (
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                              setRevokeTarget(term);
                              setReason("");
                            }}
                          >
                            <Ban className="h-4 w-4 text-red-600" />
                            <span>{tt("actions.revoke")}</span>
                          </Button>
                        ) : term.status === "revoked" ? (
                          <span className="text-xs text-gray-500">
                            <Undo2 className="mr-1 inline h-3 w-3" />
                            {term.revocation_reason ?? "—"}
                          </span>
                        ) : null}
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
        open={!!revokeTarget}
        onClose={() => setRevokeTarget(null)}
        onConfirm={async () => {
          if (!revokeTarget) return;
          await revoke.mutateAsync({ id: revokeTarget.id, reason });
          setRevokeTarget(null);
        }}
        title={tta("revokeTitle")}
        description={tta("revokeDescription")}
        confirmLabel={tta("revokeConfirm")}
        loading={revoke.isPending}
      >
        <div className="mt-3">
          <label htmlFor="reason" className="text-sm font-medium text-gray-700">
            {tta("reasonLabel")}
          </label>
          <Input
            id="reason"
            value={reason}
            onChange={(e) => setReason(e.target.value)}
            placeholder={tta("reasonPlaceholder")}
            className="mt-1"
            invalid={!!(revokeTarget && reason.length === 0)}
          />
        </div>
      </ConfirmDialog>
    </div>
  );
}
