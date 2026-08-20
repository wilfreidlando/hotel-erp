"use client";

import * as React from "react";
import {
  Activity,
  ChevronRight,
  Filter,
  RefreshCcw,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  PageError,
} from "@/presentation/primitives";
import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { useAuditLogList } from "@/features/audit/hooks";
import type { AuditLog } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { AUDIT_ACTION_LABELS } from "@/presentation/status/status-labels";

/**
 * Module 4 — Audit log viewer (Sprint 1C).
 *
 * Cross-tenant list of `audit_logs` rows. Platform admins see
 * everything; per-establishment admins are SQL-scoped server-side.
 *
 * Heavy rows can be inspected via a side-sheet that exposes the
 * `old_values` / `new_values` JSON diff.
 */
export default function PlatformAuditLogsPage() {
  const [action, setAction] = React.useState<string>("");
  const [establishmentId, setEstablishmentId] = React.useState<string>("");
  const [actorId, setActorId] = React.useState<string>("");
  const [selected, setSelected] = React.useState<AuditLog | null>(null);

  const filters = React.useMemo(
    () => ({
      action: action || undefined,
      establishment_id: establishmentId || undefined,
      actor_id: actorId || undefined,
    }),
    [action, establishmentId, actorId],
  );

  const { data, isLoading, error, isFetching, refetch } = useAuditLogList(filters);

  const items = data?.data ?? [];
  const total = data?.meta?.request_id ? items.length : items.length;

  return (
    <PlatformShell breadcrumbs={[{ label: "Journal d'audit" }]}>
    <div className="space-y-8">
      <PageHeader
        kicker="Module 4"
        title="Journal d'audit"
        description="Trace immuable de toutes les actions sensibles : créations, modifications, suppressions, événements métier."
        actions={
          <Button
            variant="outline"
            leftIcon={<RefreshCcw className="h-4 w-4" />}
            onClick={() => refetch()}
            isLoading={isFetching}
          >
            Rafraîchir
          </Button>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
          <div className="flex items-center gap-2 text-xs font-medium uppercase tracking-wider text-ink-500">
            <Filter className="h-3.5 w-3.5" />
            Filtres
          </div>
          <Input
            value={action}
            onChange={(e) => setAction(e.target.value)}
            placeholder="Action (ex. création, modification, suppression)"
            className="lg:w-64"
          />
          <Input
            value={establishmentId}
            onChange={(e) => setEstablishmentId(e.target.value.trim())}
            placeholder="Identifiant de l'établissement"
            className="lg:w-64 font-mono"
          />
          <Input
            value={actorId}
            onChange={(e) => setActorId(e.target.value.trim())}
            placeholder="Acteur (nom ou e-mail)"
            className="lg:w-64"
          />
          {(action || establishmentId || actorId) && (
            <Button
              variant="ghost"
              size="sm"
              onClick={() => {
                setAction("");
                setEstablishmentId("");
                setActorId("");
              }}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{total}</span> entrée
        {total > 1 ? "s" : ""} affichée{total > 1 ? "s" : ""}.
      </p>

      {isLoading && <PageSpinner label="Chargement du journal…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error.message)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Activity className="h-6 w-6" />}
          title="Aucune entrée"
          description="Aucun événement correspondant aux filtres."
        />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Date
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Établissement
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Action
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Cible
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Acteur
                </th>
                <th className="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Détails
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((row) => (
                <AuditRow key={row.id} row={row} onOpen={() => setSelected(row)} />
              ))}
            </tbody>
          </table>
        </Card>
      )}

      {selected && (
        <AuditDetailSheet row={selected} onClose={() => setSelected(null)} />
      )}
    </div>
    </PlatformShell>
  );
}

function AuditRow({
  row,
  onOpen,
}: {
  row: AuditLog;
  onOpen: () => void;
}) {
  const variant = getActionVariant(row.action);
  return (
    <tr
      onClick={onOpen}
      className="cursor-pointer transition-colors hover:bg-canvas-subtle/60"
    >
      <td className="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-700">
        {new Date(row.created_at).toLocaleString("fr-FR")}
      </td>
      <td className="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-500">
        {row.establishment_id ? row.establishment_id.slice(0, 8) + "…" : "—"}
      </td>
      <td className="px-4 py-3">
        <Badge variant={variant}>{AUDIT_ACTION_LABELS[row.action] ?? row.action}</Badge>
      </td>
      <td className="px-4 py-3">
        <p className="text-sm text-ink-900">
          {shortType(row.auditable_type)}
        </p>
        <p className="font-mono text-[10px] text-ink-400">
          {row.auditable_id.slice(0, 8) + "…"}
        </p>
      </td>
      <td className="px-4 py-3">
        {row.actor_id ? (
          <p className="font-mono text-xs text-ink-500">
            {row.actor_id.slice(0, 8) + "…"}
          </p>
        ) : (
          <Badge variant="muted">Système</Badge>
        )}
      </td>
      <td className="px-4 py-3 text-right">
        <ChevronRight className="ml-auto h-4 w-4 text-ink-300" />
      </td>
    </tr>
  );
}

function AuditDetailSheet({
  row,
  onClose,
}: {
  row: AuditLog;
  onClose: () => void;
}) {
  return (
    <Modal size="lg" open onClose={onClose} title={`Audit · ${AUDIT_ACTION_LABELS[row.action] ?? row.action}`}>
      <div className="flex flex-col gap-6 px-6 pb-10 pt-6">
        <Meta label="Date" value={new Date(row.created_at).toLocaleString("fr-FR")} />
        <Meta
          label="Cible"
          value={`${shortType(row.auditable_type)} · ${row.auditable_id}`}
          mono
        />
        {row.actor_id && (
          <Meta label="Acteur" value={row.actor_id} mono />
        )}
        {row.establishment_id && (
          <Meta
            label="Établissement"
            value={row.establishment_id}
            mono
          />
        )}
        {row.terminal_id && (
          <Meta label="Terminal" value={row.terminal_id} mono />
        )}
        {row.ip_address && <Meta label="Adresse IP" value={row.ip_address} mono />}
        {row.request_id && (
          <Meta label="Référence de la requête" value={row.request_id} mono />
        )}
        {row.user_agent && (
          <Meta label="Navigateur" value={row.user_agent} />
        )}

        {row.old_values && (
          <section>
            <h3 className="mb-2 text-xs font-medium uppercase tracking-wider text-ink-500">
              Anciennes valeurs
            </h3>
            <pre className="max-h-72 overflow-auto rounded-md border border-ink-100 bg-canvas-subtle/40 p-3 font-mono text-xs leading-relaxed">
              {JSON.stringify(row.old_values, null, 2)}
            </pre>
          </section>
        )}

        {row.new_values && (
          <section>
            <h3 className="mb-2 text-xs font-medium uppercase tracking-wider text-ink-500">
              Nouvelles valeurs
            </h3>
            <pre className="max-h-72 overflow-auto rounded-md border border-ink-100 bg-canvas-subtle/40 p-3 font-mono text-xs leading-relaxed">
              {JSON.stringify(row.new_values, null, 2)}
            </pre>
          </section>
        )}
      </div>
    </Modal>
  );
}

function Meta({
  label,
  value,
  mono,
}: {
  label: string;
  value: string;
  mono?: boolean;
}) {
  return (
    <div>
      <p className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-400">
        {label}
      </p>
      <p
        className={
          mono
            ? "mt-1 break-all font-mono text-xs text-ink-700"
            : "mt-1 break-words text-sm text-ink-700"
        }
      >
        {value}
      </p>
    </div>
  );
}

function getActionVariant(action: string): "success" | "warning" | "danger" | "info" | "muted" {
  if (action.includes("created")) return "success";
  if (action.includes("deleted") || action.includes("revoked")) return "danger";
  if (action.includes("updated")) return "info";
  if (action.includes("Opened") || action.includes("Closed")) return "warning";
  return "muted";
}

function shortType(fqcn: string): string {
  const m = /\\([^\\]+)$/.exec(fqcn) ?? /\/([^\/]+)$/.exec(fqcn);
  return m?.[1] ?? fqcn;
}
