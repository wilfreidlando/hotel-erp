"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, Button, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { useGoodsReceipts } from "@/features/purchasing/hooks";
import {
  formatCurrency, formatDate,
  GOODS_RECEIPT_STATUS_LABELS,
} from "@/presentation/formatters";
import { PackageOpen } from "lucide-react";

export function GoodsReceiptListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const receipts = useGoodsReceipts({ establishment_id: establishmentId });

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Réceptions" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Réceptions de marchandises"
        description="Bons de réception. La validation d'une réception déclenche automatiquement la mise à jour du stock."
      />

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={receipts.data?.data ?? []}
          onRowClick={(row) => {
            window.location.href = `/purchasing/receipts/${row.id}`;
          }}
          columns={[
            {
              key: "number",
              header: "N° Réception",
              cell: (row) => (
                <span className="font-mono text-sm font-medium text-ink-900">{row.receipt_number}</span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={GOODS_RECEIPT_STATUS_LABELS[row.status] ?? row.status}
                  variant={row.status === "VALIDATED" ? "success" : "warning"}
                  dot
                />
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
            {
              key: "total",
              header: "Montant",
              align: "right",
              cell: (row) => (
                <span className="font-medium text-ink-900">
                  {formatCurrency(row.total)}
                </span>
              ),
            },
            {
              key: "when",
              header: "Réceptionné le",
              cell: (row) => (
                <span className="text-sm text-ink-700">{formatDate(row.received_at)}</span>
              ),
            },
            {
              key: "delivery",
              header: "Bon de livraison",
              cell: (row) => (
                <span className="text-xs text-ink-500">{row.delivery_note_ref ?? "—"}</span>
              ),
            },
          ]}
          emptyState={
            <div className="flex flex-col items-center gap-3 py-12">
              <PackageOpen className="h-8 w-8 text-ink-300" />
              <p className="font-medium text-ink-900">Aucune réception</p>
              <p className="text-sm text-ink-500">
                Les réceptions sont saisies depuis un bon de commande pour valider la marchandise livrée.
              </p>
            </div>
          }
        />
      </Card>
    </main>
  );
}
