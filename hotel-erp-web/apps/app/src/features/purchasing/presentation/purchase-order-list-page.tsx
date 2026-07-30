"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, Button, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { usePurchaseOrders, useApprovePurchaseOrder, useSendPurchaseOrder } from "@/features/purchasing/hooks";
import {
  formatCurrency, formatDate,
  PURCHASE_ORDER_STATUS_LABELS, purchaseOrderStatusVariant,
} from "@/presentation/formatters";
import { ShoppingCart, Plus, Send, CheckCircle2 } from "lucide-react";

export function PurchaseOrderListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const orders = usePurchaseOrders({ establishment_id: establishmentId });
  const approve = useApprovePurchaseOrder();
  const send = useSendPurchaseOrder();

  const handleApprove = async (id: string) => {
    if (!confirm("Approuver ce bon de commande ?")) return;
    await approve.mutateAsync(id);
  };
  const handleSend = async (id: string) => {
    if (!confirm("Marquer ce bon de commande comme envoyé au fournisseur ?")) return;
    await send.mutateAsync(id);
  };

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Bons de commande" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Bons de commande"
        description="Commandes envoyées aux fournisseurs. Chaque BC peut être reçu partiellement ou en totalité."
        actions={
          <Link href="/purchasing/orders/new">
            <Button variant="primary">
              <Plus className="mr-2 h-4 w-4" />
              Nouveau BC
            </Button>
          </Link>
        }
      />

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={orders.data?.data ?? []}
          onRowClick={(row) => {
            window.location.href = `/purchasing/orders/${row.id}`;
          }}
          columns={[
            {
              key: "number",
              header: "N° BC",
              cell: (row) => (
                <span className="font-mono text-sm font-medium text-ink-900">{row.number}</span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={PURCHASE_ORDER_STATUS_LABELS[row.status] ?? row.status}
                  variant={purchaseOrderStatusVariant(row.status)}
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
                  {formatCurrency(row.total, row.currency)}
                </span>
              ),
            },
            {
              key: "order_date",
              header: "Émis le",
              cell: (row) => (
                <span className="text-sm text-ink-700">{formatDate(row.order_date)}</span>
              ),
            },
            {
              key: "expected",
              header: "Livraison prévue",
              cell: (row) => (
                <span className="text-sm text-ink-700">{formatDate(row.expected_delivery_date)}</span>
              ),
            },
            {
              key: "actions",
              header: "",
              align: "right",
              cell: (row) => {
                if (row.status === "DRAFT" || row.status === "PENDING_APPROVAL") {
                  return (
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        handleApprove(row.id);
                      }}
                      className="rounded-md bg-ink-900 px-3 py-1 text-xs font-medium text-gold-500 hover:bg-ink-800"
                    >
                      <CheckCircle2 className="mr-1 inline h-3 w-3" />
                      Approuver
                    </button>
                  );
                }
                if (row.status === "APPROVED") {
                  return (
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        handleSend(row.id);
                      }}
                      className="rounded-md bg-ink-900 px-3 py-1 text-xs font-medium text-gold-500 hover:bg-ink-800"
                    >
                      <Send className="mr-1 inline h-3 w-3" />
                      Envoyer
                    </button>
                  );
                }
                return null;
              },
            },
          ]}
          emptyState={
            <div className="flex flex-col items-center gap-3 py-12">
              <ShoppingCart className="h-8 w-8 text-ink-300" />
              <p className="font-medium text-ink-900">Aucun bon de commande</p>
              <p className="text-sm text-ink-500">
                Les bons de commande sont créés à partir des demandes approuvées ou directement ici.
              </p>
            </div>
          }
        />
      </Card>
    </main>
  );
}
