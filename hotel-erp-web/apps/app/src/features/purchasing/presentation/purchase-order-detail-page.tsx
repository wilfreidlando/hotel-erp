"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import {
  formatCurrency, formatDate,
  PURCHASE_ORDER_STATUS_LABELS, purchaseOrderStatusVariant,
  UNIT_LABELS,
} from "@/presentation/formatters";
import { PackageOpen, Truck } from "lucide-react";
import type { PurchaseOrder, UUID } from "@hotel-erp/domain-types";

export function PurchaseOrderDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();

  const order = useQuery<PurchaseOrder>({
    queryKey: ["purchase-order", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.getPurchaseOrder(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  if (order.isLoading) return <main className="p-8"><p className="text-sm text-ink-500">Chargement…</p></main>;
  if (!order.data) return <main className="p-8"><p className="text-sm italic text-ink-500">Bon de commande introuvable.</p></main>;

  const po = order.data;
  const totalReceived = po.lines.reduce((sum, l) => sum + Number(l.quantity_received), 0);
  const totalOrdered = po.lines.reduce((sum, l) => sum + Number(l.quantity_ordered), 0);
  const fullyReceived = totalReceived >= totalOrdered && totalOrdered > 0;

  return (
    <main className="mx-auto max-w-6xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Bons de commande", href: "/purchasing/orders" },
          { label: po.number },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Bon de commande"
        title={po.number}
        description={`Émis le ${formatDate(po.order_date)} — Livraison prévue ${formatDate(po.expected_delivery_date) ?? "non précisée"}`}
        actions={
          <StatusBadge
            label={PURCHASE_ORDER_STATUS_LABELS[po.status] ?? po.status}
            variant={purchaseOrderStatusVariant(po.status)}
            dot
          />
        }
      />

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Montant total</p>
            <p className="mt-3 font-display text-2xl text-ink-900">
              {formatCurrency(po.total, po.currency)}
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Articles</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{po.lines.length}</p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Qté commandée</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{totalOrdered}</p>
          </CardContent>
        </Card>
        <Card variant={fullyReceived ? "gold" : "default"}>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Qté reçue</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{totalReceived}</p>
            <p className="mt-2 text-xs text-ink-500">
              {fullyReceived ? "Livraison complète" : "Livraison en cours"}
            </p>
          </CardContent>
        </Card>
      </div>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Lignes du bon de commande</CardTitle>
          <CardDescription>
            Suivi des quantités commandées vs reçues par ligne.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={po.lines}
            columns={[
              {
                key: "desc",
                header: "Article",
                cell: (row) => (
                  <div>
                    <p className="font-medium text-ink-900">{row.description}</p>
                    {row.stock_item_id && (
                      <p className="text-xs text-ink-500">Réf. stock: {row.stock_item_id.slice(0, 8)}</p>
                    )}
                  </div>
                ),
              },
              {
                key: "ordered",
                header: "Commandé",
                align: "right",
                cell: (row) => (
                  <span className="text-sm">{row.quantity_ordered} {UNIT_LABELS[row.unit]}</span>
                ),
              },
              {
                key: "received",
                header: "Reçu",
                align: "right",
                cell: (row) => {
                  const ordered = Number(row.quantity_ordered);
                  const received = Number(row.quantity_received);
                  const isComplete = received >= ordered;
                  return (
                    <span className={`font-medium ${isComplete ? "text-emerald-700" : "text-amber-700"}`}>
                      {row.quantity_received} {UNIT_LABELS[row.unit]}
                    </span>
                  );
                },
              },
              {
                key: "remaining",
                header: "Reste",
                align: "right",
                cell: (row) => {
                  const remaining = Math.max(0, Number(row.quantity_ordered) - Number(row.quantity_received));
                  return (
                    <span className="text-sm text-ink-700">
                      {remaining} {UNIT_LABELS[row.unit]}
                    </span>
                  );
                },
              },
              {
                key: "unit",
                header: "Coût unitaire",
                align: "right",
                cell: (row) => formatCurrency(row.unit_cost, po.currency),
              },
              {
                key: "total",
                header: "Total",
                align: "right",
                cell: (row) => (
                  <span className="font-medium text-ink-900">
                    {formatCurrency(row.line_total, po.currency)}
                  </span>
                ),
              },
            ]}
          />
        </CardContent>
      </Card>

      {(po.status === "SENT" || po.status === "PARTIALLY_RECEIVED") && (
        <Card variant="gold">
          <CardHeader>
            <CardTitle>Réceptionner la marchandise</CardTitle>
            <CardDescription>
              Saisissez la réception pour mettre à jour automatiquement le stock.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <Link href={`/purchasing/receipts/new?po=${po.id}`}>
              <Button variant="primary">
                <PackageOpen className="mr-2 h-4 w-4" />
                Créer une réception
                <Truck className="ml-2 h-4 w-4" />
              </Button>
            </Link>
          </CardContent>
        </Card>
      )}

      {po.notes && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle>Notes</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{po.notes}</p>
          </CardContent>
        </Card>
      )}
    </main>
  );
}
