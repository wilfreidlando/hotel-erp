"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import { ClipboardList, Plus, PackageOpen, CheckCircle2 } from "lucide-react";
import {
  useInventoryCounts,
} from "@/features/inventory/hooks";
import {
  formatDate, formatCurrency,
  INVENTORY_COUNT_STATUS_LABELS, inventoryCountStatusVariant,
} from "@/presentation/formatters";

export function InventoryCountListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const counts = useInventoryCounts(establishmentId);

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Inventaires" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Sessions d'inventaire"
        description="Comptages physiques. La validation par un responsable applique un ajustement sur le stock théorique."
        actions={
          <Link href="/inventory/inventory-counts/new">
            <Button variant="primary">
              <Plus className="mr-2 h-4 w-4" />
              Démarrer un inventaire
            </Button>
          </Link>
        }
      />

      <Card>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={counts.data?.data ?? []}
            onRowClick={(row) => {
              window.location.href = `/inventory/inventory-counts/${row.id}`;
            }}
            columns={[
              {
                key: "reference",
                header: "Référence",
                cell: (row) => (
                  <span className="font-mono text-sm font-medium text-ink-900">{row.reference}</span>
                ),
              },
              {
                key: "status",
                header: "Statut",
                cell: (row) => (
                  <StatusBadge
                    label={INVENTORY_COUNT_STATUS_LABELS[row.status] ?? row.status}
                    variant={inventoryCountStatusVariant(row.status)}
                    dot
                  />
                ),
              },
              {
                key: "started",
                header: "Démarré le",
                cell: (row) => (
                  <span className="text-sm text-ink-700">{formatDate(row.started_at)}</span>
                ),
              },
              {
                key: "validated",
                header: "Validé le",
                cell: (row) => (
                  <span className="text-sm text-ink-700">{formatDate(row.validated_at)}</span>
                ),
              },
              {
                key: "variance",
                header: "Écart total",
                align: "right",
                cell: (row) => (
                  <span className={`text-sm font-medium ${
                    Number(row.total_variance_cost) === 0
                      ? "text-ink-500"
                      : Number(row.total_variance_cost) < 0
                      ? "text-ruby-700"
                      : "text-emerald-700"
                  }`}>
                    {formatCurrency(row.total_variance_cost)}
                  </span>
                ),
              },
              {
                key: "lines",
                header: "Articles",
                align: "right",
                cell: (row) => (
                  <span className="text-sm text-ink-700">{row.lines.length}</span>
                ),
              },
            ]}
            emptyState={
              <div className="flex flex-col items-center gap-3 py-12">
                <ClipboardList className="h-8 w-8 text-ink-300" />
                <div className="text-center">
                  <p className="font-medium text-ink-900">Aucun inventaire</p>
                  <p className="mt-1 text-sm text-ink-500">
                    Démarrez une session pour comparer votre stock théorique au stock physique.
                  </p>
                </div>
                <Link href="/inventory/inventory-counts/new">
                  <Button variant="primary" size="sm" className="mt-2">
                    Démarrer un inventaire
                  </Button>
                </Link>
              </div>
            }
          />
        </CardContent>
      </Card>
    </main>
  );
}
