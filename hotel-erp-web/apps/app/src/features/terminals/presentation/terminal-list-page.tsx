"use client";

import * as React from "react";
import { MonitorSmartphone, Plus } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  DataTable,
} from "@/presentation/primitives";
import { useTerminalList, useRevokeTerminal, useDecommissionTerminal } from "./use-terminals";
import { useEstablishmentId } from "@hotel-erp/state";
import type { Terminal, TerminalStatus } from "@hotel-erp/domain-types";

const STATUS_LABEL: Record<TerminalStatus, string> = {
  active: "Actif",
  revoked: "Révoqué",
  lost: "Perdu",
  decommissioned: "Hors service",
};

const STATUS_VARIANT: Record<TerminalStatus, "success" | "danger" | "warning" | "muted"> = {
  active: "success",
  revoked: "danger",
  lost: "warning",
  decommissioned: "muted",
};

export function TerminalListPage() {
  const activeEstablishmentId = useEstablishmentId();
  const { data, isLoading } = useTerminalList({
    establishment_id: activeEstablishmentId ?? undefined,
  });
  const revoke = useRevokeTerminal();
  const decommission = useDecommissionTerminal();

  if (!activeEstablishmentId) {
    return (
      <EmptyState
        title="Aucun établissement actif"
        description="Sélectionnez un établissement dans le menu latéral pour voir ses terminaux."
      />
    );
  }

  if (isLoading) return <PageSpinner label="Chargement des terminaux…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 1"
        title="Terminaux"
        description="Tous les appareils enregistrés sur l'établissement — POS, kiosques, réceptions mobiles."
        actions={
          <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />}>
            Enregistrer un terminal
          </Button>
        }
      />

      {items.length === 0 ? (
        <EmptyState
          icon={<MonitorSmartphone className="h-6 w-6" />}
          title="Aucun terminal"
          description="Aucun terminal n'est enregistré sur cet établissement."
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Enregistrer un terminal</Button>}
        />
      ) : (
        <DataTable
          rowKey={(t) => t.id}
          columns={[
            {
              key: "name",
              header: "Nom",
              cell: (t) => <span className="font-medium text-ink-900">{t.name}</span>,
            },
            {
              key: "type",
              header: "Type",
              cell: (t) => <span className="text-xs uppercase tracking-wider text-ink-500">{t.type}</span>,
            },
            {
              key: "platform",
              header: "Plateforme",
              cell: (t) => <span className="text-sm text-ink-700">{t.platform ?? "—"}</span>,
            },
            {
              key: "last_seen",
              header: "Dernière connexion",
              cell: (t) => (
                <span className="font-mono text-xs tabular-nums text-ink-500">
                  {t.last_seen_at ? new Date(t.last_seen_at).toLocaleString("fr-FR") : "—"}
                </span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (t) => <Badge variant={STATUS_VARIANT[t.status]}>{STATUS_LABEL[t.status]}</Badge>,
            },
            {
              key: "actions",
              header: "",
              align: "right",
              cell: (t) => (
                <div className="flex justify-end gap-1">
                  {t.status === "active" && (
                    <>
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() => decommission.mutate({ id: t.id })}
                        isLoading={decommission.isPending}
                      >
                        Désactiver
                      </Button>
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() => revoke.mutate({ id: t.id, reason: "manual revoke" })}
                        isLoading={revoke.isPending}
                      >
                        Révoquer
                      </Button>
                    </>
                  )}
                </div>
              ),
            },
          ]}
          rows={items}
        />
      )}
    </div>
  );
}
