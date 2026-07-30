"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, StatusBadge, DataTable,
} from "@/presentation/primitives";
import { useSuppliers } from "@/features/purchasing/hooks";
import { Plus, Search, Mail, Phone, Building2 } from "lucide-react";

export function SupplierListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";
  const suppliers = useSuppliers({ establishment_id: establishmentId });
  const [search, setSearch] = React.useState("");

  const filtered = (suppliers.data?.data ?? []).filter((s) =>
    !search || s.name.toLowerCase().includes(search.toLowerCase()) || s.code.toLowerCase().includes(search.toLowerCase()),
  );

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Fournisseurs" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Fournisseurs"
        description="Annuaire des fournisseurs réguliers. Chaque fournisseur a ses conditions de paiement et sa devise."
        actions={
          <Link href="/purchasing/suppliers/new">
            <Button variant="primary">
              <Plus className="mr-2 h-4 w-4" />
              Nouveau fournisseur
            </Button>
          </Link>
        }
      />

      <Card className="mb-6">
        <CardContent>
          <div className="relative">
            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
            <input
              type="text"
              placeholder="Rechercher par nom ou code"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="w-full rounded-md border border-ink-200 pl-9 pr-3 py-2 text-sm"
            />
          </div>
        </CardContent>
      </Card>

      <Card>
        <DataTable
          rowKey={(r) => r.id}
          rows={filtered}
          onRowClick={(row) => {
            window.location.href = `/purchasing/suppliers/${row.id}`;
          }}
          columns={[
            {
              key: "code",
              header: "Code",
              cell: (row) => (
                <span className="font-mono text-sm text-ink-700">{row.code}</span>
              ),
            },
            {
              key: "name",
              header: "Fournisseur",
              cell: (row) => (
                <div className="flex items-center gap-3">
                  <div className="rounded-md bg-canvas-subtle p-2">
                    <Building2 className="h-4 w-4 text-ink-700" />
                  </div>
                  <div>
                    <p className="font-medium text-ink-900">{row.name}</p>
                    {row.legal_name && row.legal_name !== row.name && (
                      <p className="text-xs text-ink-500">{row.legal_name}</p>
                    )}
                  </div>
                </div>
              ),
            },
            {
              key: "contact",
              header: "Contact",
              cell: (row) => (
                <div className="space-y-1 text-xs">
                  {row.contact_name && <p className="text-ink-700">{row.contact_name}</p>}
                  {row.email && (
                    <p className="flex items-center gap-1 text-ink-500">
                      <Mail className="h-3 w-3" />
                      {row.email}
                    </p>
                  )}
                  {row.phone && (
                    <p className="flex items-center gap-1 text-ink-500">
                      <Phone className="h-3 w-3" />
                      {row.phone}
                    </p>
                  )}
                </div>
              ),
            },
            {
              key: "terms",
              header: "Conditions",
              align: "right",
              cell: (row) => (
                <span className="text-sm text-ink-700">
                  {row.payment_terms_days} jours
                </span>
              ),
            },
            {
              key: "currency",
              header: "Devise",
              cell: (row) => (
                <span className="text-xs font-medium text-ink-700">{row.currency}</span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (row) => (
                <StatusBadge
                  label={row.is_active ? "Actif" : "Inactif"}
                  variant={row.is_active ? "success" : "muted"}
                  dot
                />
              ),
            },
          ]}
          emptyState={
            <div className="flex flex-col items-center gap-3 py-12">
              <Building2 className="h-8 w-8 text-ink-300" />
              <p className="font-medium text-ink-900">Aucun fournisseur</p>
              <p className="text-sm text-ink-500">
                Ajoutez vos premiers fournisseurs pour pouvoir émettre des bons de commande.
              </p>
            </div>
          }
        />
      </Card>
    </main>
  );
}
