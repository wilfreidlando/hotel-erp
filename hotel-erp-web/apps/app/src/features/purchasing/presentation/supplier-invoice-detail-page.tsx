"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import {
  formatCurrency, formatDate, formatDateTime,
  SUPPLIER_INVOICE_STATUS_LABELS, supplierInvoiceStatusVariant,
} from "@/presentation/formatters";
import { useApproveSupplierInvoice, usePaySupplierInvoice, useRunThreeWayMatch } from "@/features/purchasing/hooks";
import { CheckCircle2, CreditCard, Play, AlertCircle, Upload } from "lucide-react";
import { useHasPermission } from "@/application/rbac/usePermission";
import { SupplierInvoiceUpload } from "@/features/documents/presentation";
import { useState } from "react";
import type { SupplierInvoice, UUID } from "@hotel-erp/domain-types";

export function SupplierInvoiceDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? null;
  const canUpload = useHasPermission("establishment.document.create");
  const [uploadOpen, setUploadOpen] = useState(false);

  const invoice = useQuery<SupplierInvoice>({
    queryKey: ["supplier-invoice", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.getSupplierInvoice(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  const runMatch = useRunThreeWayMatch();
  const approve = useApproveSupplierInvoice();
  const pay = usePaySupplierInvoice();

  if (invoice.isLoading) return <main className="p-8"><p className="text-sm text-ink-500">Chargement…</p></main>;
  if (!invoice.data) return <main className="p-8"><p className="text-sm italic text-ink-500">Facture introuvable.</p></main>;

  const inv = invoice.data;
  const overdue = new Date(inv.due_date) < new Date() && inv.status !== "PAID";

  return (
    <main className="mx-auto max-w-5xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Factures", href: "/purchasing/invoices" },
          { label: inv.invoice_number },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Facture fournisseur"
        title={inv.invoice_number}
        description={`Reçue le ${formatDate(inv.invoice_date)}`}
        actions={
          <StatusBadge
            label={SUPPLIER_INVOICE_STATUS_LABELS[inv.status] ?? inv.status}
            variant={supplierInvoiceStatusVariant(inv.status)}
            dot
          />
        }
      />

      {overdue && (
        <Card className="mb-6 border-l-4 border-l-ruby-500 bg-ruby-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <AlertCircle className="h-5 w-5 text-ruby-700" />
              <div>
                <p className="font-medium text-ruby-900">Échéance dépassée</p>
                <p className="text-sm text-ruby-700">
                  Cette facture devait être payée le {formatDate(inv.due_date)}.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Sous-total</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{formatCurrency(inv.subtotal, inv.currency)}</p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">TVA</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{formatCurrency(inv.tax_total, inv.currency)}</p>
          </CardContent>
        </Card>
        <Card variant="gold">
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Total TTC</p>
            <p className="mt-3 font-display text-2xl text-ink-900">{formatCurrency(inv.total, inv.currency)}</p>
          </CardContent>
        </Card>
      </div>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Informations</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
            <div className="flex justify-between">
              <dt className="text-ink-500">Date de facture</dt>
              <dd className="text-ink-900">{formatDate(inv.invoice_date)}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-ink-500">Échéance</dt>
              <dd className="text-ink-900">{formatDate(inv.due_date)}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-ink-500">Devise</dt>
              <dd className="text-ink-900">{inv.currency}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-ink-500">Bon de commande</dt>
              <dd className="text-ink-900">
                {inv.po_id ? (
                  <Link href={`/purchasing/orders/${inv.po_id}`} className="text-gold-700 hover:underline">
                    Voir le BC
                  </Link>
                ) : (
                  <span className="text-ink-500">—</span>
                )}
              </dd>
            </div>
            {inv.matched_at && (
              <div className="flex justify-between">
                <dt className="text-ink-500">Rapprochée le</dt>
                <dd className="text-ink-900">{formatDateTime(inv.matched_at)}</dd>
              </div>
            )}
            {inv.approved_at && (
              <div className="flex justify-between">
                <dt className="text-ink-500">Approuvée le</dt>
                <dd className="text-ink-900">{formatDateTime(inv.approved_at)}</dd>
              </div>
            )}
            {inv.paid_at && (
              <div className="flex justify-between">
                <dt className="text-ink-500">Payée le</dt>
                <dd className="text-ink-900">{formatDateTime(inv.paid_at)}</dd>
              </div>
            )}
          </dl>
        </CardContent>
      </Card>

      {inv.dispute_reason && (
        <Card className="mb-6 border-l-4 border-l-ruby-500">
          <CardHeader>
            <CardTitle>Motif du litige</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{inv.dispute_reason}</p>
          </CardContent>
        </Card>
      )}

      {/* Actions */}
      <Card>
        <CardHeader>
          <CardTitle>Actions</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="flex flex-wrap gap-3">
            {canUpload && establishmentId && (
              <button
                type="button"
                onClick={() => setUploadOpen(true)}
                className="inline-flex items-center rounded-md border border-ink-300 bg-canvas px-4 py-2 text-sm font-medium text-ink-900 hover:bg-ink-50"
              >
                <Upload className="mr-2 h-4 w-4" />
                Joindre le PDF scanné
              </button>
            )}
            {inv.status === "PENDING_MATCH" && (
              <button
                type="button"
                onClick={() => runMatch.mutate(id)}
                className="inline-flex items-center rounded-md bg-ink-900 px-4 py-2 text-sm font-medium text-gold-500 hover:bg-ink-800"
              >
                <Play className="mr-2 h-4 w-4" />
                Lancer le rapprochement 3-way
              </button>
            )}
            {(inv.status === "THREE_WAY_MATCHED" || inv.status === "TWO_WAY_MATCHED") && (
              <button
                type="button"
                onClick={() => approve.mutate(id)}
                className="inline-flex items-center rounded-md bg-ink-900 px-4 py-2 text-sm font-medium text-gold-500 hover:bg-ink-800"
              >
                <CheckCircle2 className="mr-2 h-4 w-4" />
                Approuver
              </button>
            )}
            {inv.status === "APPROVED" && (
              <button
                type="button"
                onClick={() => pay.mutate(id)}
                className="inline-flex items-center rounded-md bg-ink-900 px-4 py-2 text-sm font-medium text-gold-500 hover:bg-ink-800"
              >
                <CreditCard className="mr-2 h-4 w-4" />
                Marquer comme payée
              </button>
            )}
          </div>
        </CardContent>
      </Card>

      {uploadOpen && establishmentId && (
        <SupplierInvoiceUpload
          open={uploadOpen}
          onClose={() => setUploadOpen(false)}
          establishmentId={establishmentId}
          supplierId={inv.supplier_id}
          invoiceId={inv.id}
          invoiceNumber={inv.invoice_number}
          onUploaded={() => {
            // L'invoice est maintenant liée à son document via
            // supplier_invoices.document_id (mis à jour côté serveur).
            // L'UI recharge la facture pour afficher le lien.
            invoice.refetch();
          }}
        />
      )}
    </main>
  );
}
