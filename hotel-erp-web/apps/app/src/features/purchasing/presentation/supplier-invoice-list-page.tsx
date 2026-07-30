"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, Button, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { useSupplierInvoices, useRunThreeWayMatch, useApproveSupplierInvoice, usePaySupplierInvoice } from "@/features/purchasing/hooks";
import {
  formatCurrency, formatDate,
  SUPPLIER_INVOICE_STATUS_LABELS, supplierInvoiceStatusVariant,
} from "@/presentation/formatters";
import { Receipt, CheckCircle2, AlertCircle, Banknote, Play, CreditCard } from "lucide-react";

export function SupplierInvoiceListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const invoices = useSupplierInvoices({ establishment_id: establishmentId });
  const runMatch = useRunThreeWayMatch();
  const approve = useApproveSupplierInvoice();
  const pay = usePaySupplierInvoice();

  const runThreeWayMatch = async (id: string) => {
    if (!confirm("Lancer le rapprochement 3-way (BC + Réception + Facture) ?")) return;
    try {
      await runMatch.mutateAsync(id);
    } catch (err) {
      // ThreeWayMatchFailedException handled by toast
    }
  };
  const handleApprove = async (id: string) => {
    if (!confirm("Approuver cette facture ?")) return;
    await approve.mutateAsync(id);
  };
  const handlePay = async (id: string) => {
    if (!confirm("Marquer cette facture comme payée ?")) return;
    await pay.mutateAsync(id);
  };

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Factures" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Factures fournisseurs"
        description="Factures reçues. Le rapprochement 3-way compare commande, réception et facture avant approbation."
        actions={
          <Link href="/purchasing/invoices/new">
            <Button variant="primary">
              <Receipt className="mr-2 h-4 w-4" />
              Nouvelle facture
            </Button>
          </Link>
        }
      />

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={invoices.data?.data ?? []}
          onRowClick={(row) => {
            window.location.href = `/purchasing/invoices/${row.id}`;
          }}
          columns={[
            {
              key: "number",
              header: "N° Facture",
              cell: (row) => (
                <span className="font-mono text-sm font-medium text-ink-900">{row.invoice_number}</span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={SUPPLIER_INVOICE_STATUS_LABELS[row.status] ?? row.status}
                  variant={supplierInvoiceStatusVariant(row.status)}
                  dot
                />
              ),
            },
            {
              key: "date",
              header: "Reçue le",
              cell: (row) => (
                <span className="text-sm text-ink-700">{formatDate(row.invoice_date)}</span>
              ),
            },
            {
              key: "due",
              header: "Échéance",
              cell: (row) => {
                const due = new Date(row.due_date);
                const now = new Date();
                const overdue = due < now && row.status !== "PAID";
                return (
                  <span className={`text-sm ${overdue ? "font-medium text-ruby-700" : "text-ink-700"}`}>
                    {formatDate(row.due_date)}
                    {overdue && " ⚠"}
                  </span>
                );
              },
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
              key: "actions",
              header: "",
              align: "right",
              cell: (row) => {
                if (row.status === "PENDING_MATCH") {
                  return (
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        runThreeWayMatch(row.id);
                      }}
                      className="rounded-md bg-ink-900 px-3 py-1 text-xs font-medium text-gold-500 hover:bg-ink-800"
                    >
                      <Play className="mr-1 inline h-3 w-3" />
                      Rapprocher
                    </button>
                  );
                }
                if (row.status === "THREE_WAY_MATCHED" || row.status === "TWO_WAY_MATCHED") {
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
                        handlePay(row.id);
                      }}
                      className="rounded-md bg-ink-900 px-3 py-1 text-xs font-medium text-gold-500 hover:bg-ink-800"
                    >
                      <CreditCard className="mr-1 inline h-3 w-3" />
                      Marquer payée
                    </button>
                  );
                }
                return null;
              },
            },
          ]}
          emptyState={
            <div className="flex flex-col items-center gap-3 py-12">
              <Receipt className="h-8 w-8 text-ink-300" />
              <p className="font-medium text-ink-900">Aucune facture</p>
              <p className="text-sm text-ink-500">
                Les factures fournisseurs sont saisies ici puis passent par le rapprochement 3-way.
              </p>
            </div>
          }
        />
      </Card>
    </main>
  );
}
