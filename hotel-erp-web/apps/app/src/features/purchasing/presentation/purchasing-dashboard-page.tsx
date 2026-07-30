"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import {
  Truck, Users, Package, ShoppingCart, Receipt, ScrollText,
  CheckCircle2, AlertCircle, Clock, ChevronRight,
} from "lucide-react";
import {
  usePurchasingDashboard, usePurchaseRequests,
  usePurchaseOrders, useSupplierInvoices,
} from "@/features/purchasing/hooks";
import {
  formatCurrency, formatDate,
  PURCHASE_REQUEST_STATUS_LABELS, purchaseRequestStatusVariant,
  PURCHASE_ORDER_STATUS_LABELS, purchaseOrderStatusVariant,
  SUPPLIER_INVOICE_STATUS_LABELS, supplierInvoiceStatusVariant,
} from "@/presentation/formatters";

export function PurchasingDashboardPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const dashboard = usePurchasingDashboard(establishmentId);
  const pendingPRs = usePurchaseRequests({ establishment_id: establishmentId, status: "PENDING_APPROVAL" });
  const openPOs = usePurchaseOrders({ establishment_id: establishmentId });
  const pendingInvoices = useSupplierInvoices({ establishment_id: establishmentId, status: "PENDING_MATCH" });

  const totalToPay = dashboard.data?.total_to_pay_amount ?? 0;
  const urgentPRCount = pendingPRs.data?.data?.length ?? 0;
  const openPOCount = dashboard.data?.open_purchase_orders ?? 0;
  const pendingInvoiceCount = dashboard.data?.pending_invoices ?? 0;

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Approvisionnements" }]} className="mb-3" />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="mb-2 text-micro uppercase tracking-[0.2em] text-gold-700">
            Module 33
          </p>
          <h1 className="font-display text-display-md text-ink-900">
            Approvisionnements
          </h1>
          <p className="mt-3 max-w-2xl text-sm text-ink-500 leading-relaxed">
            Suivi complet du cycle : demande interne → bon de commande → réception → facture → rapprochement 3-way → paiement.
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Link href="/purchasing/suppliers">
            <Button variant="outline">
              <Users className="mr-2 h-4 w-4" />
              Fournisseurs
            </Button>
          </Link>
          <Link href="/purchasing/request/new">
            <Button variant="primary">
              <ScrollText className="mr-2 h-4 w-4" />
              Nouvelle demande
            </Button>
          </Link>
        </div>
      </header>

      {/* KPIs */}
      <div className="mb-8 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <Card>
          <CardContent>
            <div className="flex items-start justify-between">
              <div>
                <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                  Demandes à valider
                </p>
                <p className="mt-3 font-display text-2xl text-ink-900">
                  {urgentPRCount}
                </p>
                {urgentPRCount > 0 && (
                  <p className="mt-2 text-xs text-amber-700">
                    Action requise de votre part
                  </p>
                )}
              </div>
              <div className="rounded-md bg-amber-50 p-2 text-amber-700">
                <Clock className="h-5 w-5" />
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent>
            <div className="flex items-start justify-between">
              <div>
                <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                  Bons de commande ouverts
                </p>
                <p className="mt-3 font-display text-2xl text-ink-900">{openPOCount}</p>
                <p className="mt-2 text-xs text-ink-500">
                  Envoyés ou en cours de livraison
                </p>
              </div>
              <div className="rounded-md bg-blue-50 p-2 text-blue-700">
                <ShoppingCart className="h-5 w-5" />
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent>
            <div className="flex items-start justify-between">
              <div>
                <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                  Factures à rapprocher
                </p>
                <p className="mt-3 font-display text-2xl text-ink-900">{pendingInvoiceCount}</p>
                <p className="mt-2 text-xs text-ink-500">
                  Contrôle 3-way à effectuer
                </p>
              </div>
              <div className="rounded-md bg-ruby-50 p-2 text-ruby-700">
                <AlertCircle className="h-5 w-5" />
              </div>
            </div>
          </CardContent>
        </Card>

        <Card variant="gold">
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              À payer
            </p>
            <p className="mt-3 font-display text-2xl text-ink-900">
              {formatCurrency(totalToPay)}
            </p>
            <p className="mt-2 text-xs text-ink-500">
              Factures validées, en attente de règlement
            </p>
          </CardContent>
        </Card>
      </div>

      {/* Sections */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {/* Demandes à valider */}
        <Card variant="gold">
          <CardHeader className="flex flex-row items-center justify-between">
            <div>
              <CardTitle>Demandes à valider</CardTitle>
              <CardDescription>
                Demandes internes en attente de votre approbation.
              </CardDescription>
            </div>
            <Link href="/purchasing/request">
              <Button variant="outline" size="sm">Voir tout</Button>
            </Link>
          </CardHeader>
          <CardContent>
            {pendingPRs.data?.data?.length === 0 ? (
              <div className="flex items-center gap-2 rounded-md bg-emerald-50 p-4 text-sm text-emerald-700">
                <CheckCircle2 className="h-4 w-4" />
                Aucune demande en attente. Bravo.
              </div>
            ) : (
              <ul className="divide-y divide-ink-100">
                {pendingPRs.data?.data?.slice(0, 5).map((pr) => (
                  <li key={pr.id}>
                    <Link
                      href={`/purchasing/request/${pr.id}`}
                      className="flex items-center justify-between py-3 hover:text-gold-700"
                    >
                      <div>
                        <p className="font-medium text-ink-900">{pr.number}</p>
                        <p className="text-xs text-ink-500">
                          {pr.justification?.slice(0, 60) ?? "Sans motif"}
                        </p>
                      </div>
                      <div className="flex items-center gap-3">
                        <span className="font-medium text-ink-900">
                          {formatCurrency(pr.total_estimated, pr.currency)}
                        </span>
                        <ChevronRight className="h-4 w-4 text-ink-400" />
                      </div>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </CardContent>
        </Card>

        {/* Bons de commande récents */}
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <div>
              <CardTitle>Bons de commande récents</CardTitle>
              <CardDescription>
                Dernières commandes fournisseurs actives.
              </CardDescription>
            </div>
            <Link href="/purchasing/orders">
              <Button variant="outline" size="sm">Voir tout</Button>
            </Link>
          </CardHeader>
          <CardContent>
            {openPOs.data?.data?.length === 0 ? (
              <p className="text-sm italic text-ink-400">Aucun bon de commande.</p>
            ) : (
              <ul className="divide-y divide-ink-100">
                {openPOs.data?.data?.slice(0, 5).map((po) => (
                  <li key={po.id}>
                    <Link
                      href={`/purchasing/orders/${po.id}`}
                      className="flex items-center justify-between py-3 hover:text-gold-700"
                    >
                      <div>
                        <p className="font-medium text-ink-900">{po.number}</p>
                        <p className="text-xs text-ink-500">
                          Émis le {formatDate(po.order_date)}
                        </p>
                      </div>
                      <div className="flex items-center gap-3">
                        <StatusBadge
                          label={PURCHASE_ORDER_STATUS_LABELS[po.status] ?? po.status}
                          variant={purchaseOrderStatusVariant(po.status)}
                          dot
                        />
                        <span className="font-medium text-ink-900">
                          {formatCurrency(po.total, po.currency)}
                        </span>
                      </div>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </CardContent>
        </Card>

        {/* Factures à rapprocher */}
        <Card className="lg:col-span-2">
          <CardHeader className="flex flex-row items-center justify-between">
            <div>
              <CardTitle>Factures à rapprocher</CardTitle>
              <CardDescription>
                Le rapprochement 3-way compare le bon de commande, la réception et la facture — pour bloquer tout écart suspect.
              </CardDescription>
            </div>
            <Link href="/purchasing/invoices">
              <Button variant="outline" size="sm">Voir tout</Button>
            </Link>
          </CardHeader>
          <CardContent>
            <DataTable
              rowKey={(r) => r.id}
              rows={pendingInvoices.data?.data ?? []}
              onRowClick={(row) => {
                window.location.href = `/purchasing/invoices/${row.id}`;
              }}
              columns={[
                {
                  key: "invoice",
                  header: "N° Facture",
                  cell: (row) => (
                    <span className="font-mono text-ink-900">{row.invoice_number}</span>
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
                  cell: (row) => (
                    <span className="text-sm text-ink-700">{formatDate(row.due_date)}</span>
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
                  cell: (row) => (
                    <ChevronRight className="h-4 w-4 text-ink-400" />
                  ),
                },
              ]}
              emptyState={
                <p className="py-8 text-center text-sm italic text-ink-400">
                  Aucune facture en attente de rapprochement.
                </p>
              }
            />
          </CardContent>
        </Card>
      </div>
    </main>
  );
}
