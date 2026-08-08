"use client";

import * as React from "react";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import {
  formatDateTime, formatCurrency,
  GOODS_RECEIPT_STATUS_LABELS,
} from "@/presentation/formatters";
import type { GoodsReceipt, UUID } from "@hotel-erp/domain-types";

export function GoodsReceiptDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();

  const receipt = useQuery<GoodsReceipt>({
    queryKey: ["goods-receipt", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.getGoodsReceipt(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  if (receipt.isLoading) return <main className="p-8"><p className="text-sm">Chargement…</p></main>;
  if (!receipt.data) return <main className="p-8"><p className="text-sm italic">Réception introuvable.</p></main>;

  const r = receipt.data;

  return (
    <main className="mx-auto max-w-5xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Réceptions", href: "/purchasing/receipts" },
          { label: r.receipt_number },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Réception de marchandises"
        title={r.receipt_number}
        description={`Réceptionné le ${formatDateTime(r.received_at)}`}
        actions={
          <StatusBadge
            label={GOODS_RECEIPT_STATUS_LABELS[r.status] ?? r.status}
            variant={r.status === "VALIDATED" ? "success" : "warning"}
            dot
          />
        }
      />

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Montant</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{formatCurrency(r.total)}</p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Lignes</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{r.lines.length}</p>
          </CardContent>
        </Card>
        <Card variant="gold">
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Bon de livraison</p>
            <p className="mt-3 font-medium text-ink-900">{r.delivery_note_ref ?? "—"}</p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Lignes de la réception</CardTitle>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={r.lines}
            columns={[
              {
                key: "st",
                header: "Article",
                cell: (row) => (
                  <span className="font-medium text-ink-900">{(row.stock_item_id ?? "—").slice(0, 8)}</span>
                ),
              },
              {
                key: "qty",
                header: "Quantité",
                align: "right",
                cell: (row) => (
                  <span className="text-sm">{String(row.quantity_received)}</span>
                ),
              },
              {
                key: "cost",
                header: "Coût",
                align: "right",
                cell: (row) => formatCurrency(row.unit_cost),
              },
              {
                key: "total",
                header: "Total",
                align: "right",
                cell: (row) => (
                  <span className="font-medium">{formatCurrency(row.line_total)}</span>
                ),
              },
              {
                key: "warehouse",
                header: "Entrepôt",
                cell: (row) => (
                  <span className="text-xs text-ink-500">{row.warehouse_id.slice(0, 8)}</span>
                ),
              },
            ]}
          />
        </CardContent>
      </Card>
    </main>
  );
}
