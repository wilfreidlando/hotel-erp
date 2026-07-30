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
} from "@/presentation/formatters";
import { Building2, Mail, Phone, ShoppingCart, FileText } from "lucide-react";
import type { Supplier, PurchaseOrder, UUID } from "@hotel-erp/domain-types";

export function SupplierDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";

  const supplier = useQuery<Supplier>({
    queryKey: ["supplier", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.getSupplier(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  const orders = useQuery({
    queryKey: ["supplier-orders", id, establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.listPurchaseOrders({
        establishment_id: establishmentId,
        supplier_id: id,
      } as { establishment_id: UUID; supplier_id: UUID });
      return res.data;
    },
    enabled: !!session && !!id,
  });

  if (supplier.isLoading) return <main className="p-8"><p className="text-sm text-ink-500">Chargement…</p></main>;
  if (!supplier.data) return <main className="p-8"><p className="text-sm italic text-ink-500">Fournisseur introuvable.</p></main>;

  const s = supplier.data;
  const totalSpent = (orders.data ?? []).reduce((sum, o) => sum + Number(o.total), 0);
  const address = s.address as Record<string, string> | null;

  return (
    <main className="mx-auto max-w-6xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Fournisseurs", href: "/purchasing/suppliers" },
          { label: s.name },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Fournisseur"
        title={s.name}
        description={s.legal_name && s.legal_name !== s.name ? s.legal_name : `Code ${s.code}`}
        actions={
          <StatusBadge
            label={s.is_active ? "Actif" : "Inactif"}
            variant={s.is_active ? "success" : "muted"}
            dot
          />
        }
      />

      <div className="mb-6 grid grid-cols-1 gap-6 md:grid-cols-3">
        <Card className="md:col-span-2">
          <CardHeader>
            <CardTitle>Coordonnées</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
              <Item icon={<Building2 className="h-4 w-4" />} label="Code">{s.code}</Item>
              {s.contact_name && <Item icon={<Building2 className="h-4 w-4" />} label="Contact">{s.contact_name}</Item>}
              {s.email && <Item icon={<Mail className="h-4 w-4" />} label="Email">{s.email}</Item>}
              {s.phone && <Item icon={<Phone className="h-4 w-4" />} label="Téléphone">{s.phone}</Item>}
              {s.tax_id && <Item label="N° TVA">{s.tax_id}</Item>}
              <Item label="Conditions">{s.payment_terms_days} jours</Item>
              <Item label="Devise">{s.currency}</Item>
              <Item label="Langue">{s.preferred_language}</Item>
            </dl>
            {address && (
              <div className="mt-4 rounded-md bg-canvas-subtle p-3 text-sm">
                <p className="font-medium text-ink-900">Adresse</p>
                <p className="text-ink-700">
                  {[address.street, address.postal_code, address.city, address.country].filter(Boolean).join(", ")}
                </p>
              </div>
            )}
          </CardContent>
        </Card>

        <Card variant="gold">
          <CardHeader>
            <CardTitle>Statistiques</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div>
                <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Total commandé</p>
                <p className="mt-1 font-display text-2xl text-ink-900">
                  {formatCurrency(totalSpent, s.currency)}
                </p>
              </div>
              <div>
                <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Bons de commande</p>
                <p className="mt-1 font-display text-2xl text-ink-900">{orders.data?.length ?? 0}</p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card className="mb-6">
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Historique des commandes</CardTitle>
            <CardDescription>Tous les bons de commande émis à ce fournisseur.</CardDescription>
          </div>
          <Link href={`/purchasing/orders/new?supplier=${s.id}`}>
            <Button variant="primary" size="sm">
              <FileText className="mr-2 h-4 w-4" />
              Nouveau BC
            </Button>
          </Link>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={orders.data ?? []}
            onRowClick={(row) => {
              window.location.href = `/purchasing/orders/${row.id}`;
            }}
            columns={[
              {
                key: "number",
                header: "N°",
                cell: (row) => <span className="font-mono text-sm">{row.number}</span>,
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
                key: "date",
                header: "Date",
                cell: (row) => <span className="text-sm">{formatDate(row.order_date)}</span>,
              },
              {
                key: "total",
                header: "Montant",
                align: "right",
                cell: (row) => <span className="font-medium">{formatCurrency(row.total, row.currency)}</span>,
              },
            ]}
            emptyState={
              <p className="py-8 text-center text-sm italic text-ink-400">
                Aucune commande pour ce fournisseur.
              </p>
            }
          />
        </CardContent>
      </Card>

      {s.notes && (
        <Card>
          <CardHeader>
            <CardTitle>Notes</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{s.notes}</p>
          </CardContent>
        </Card>
      )}
    </main>
  );
}

function Item({ icon, label, children }: { icon?: React.ReactNode; label: string; children: React.ReactNode }) {
  return (
    <div className="flex items-start gap-2">
      {icon && <div className="mt-0.5 text-ink-400">{icon}</div>}
      <div>
        <p className="text-xs text-ink-500">{label}</p>
        <p className="text-ink-900">{children}</p>
      </div>
    </div>
  );
}
