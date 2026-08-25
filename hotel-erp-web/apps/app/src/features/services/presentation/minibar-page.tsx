"use client";

import * as React from "react";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Breadcrumbs, Button, DataTable, Badge,
} from "@/presentation/primitives";
import { BrandMark } from "@/presentation/branding/brand-mark";
import { Wine, Plus, Receipt, Bed } from "lucide-react";
import { formatDate } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";

interface MinibarConsumption {
  id: string;
  room_id: string;
  reservation_id: string | null;
  consumptions: Array<{ product_name: string; quantity: number; amount: string }>;
  posted_to_folio_at: string | null;
  declared_at: string;
  declared_by_user_id: string;
}

export function MinibarPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const fx = useCurrencyConversion();
  const consumptions = useQuery({
    queryKey: ["minibar-consumptions", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.services.listMinibarConsumptions({ establishment_id: establishmentId });
      return res.data;
    },
    enabled: !!session,
  });

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Minibar" }]} className="mb-3" />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div className="flex items-center gap-4">
          <BrandMark size="md" />
          <div>
            <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
              Module 17
            </p>
            <h1 className="font-display text-display-md text-ink-900">Minibar</h1>
            <p className="mt-2 max-w-2xl text-sm text-ink-500">
              Consommations minibar des chambres. Le stock décrémente automatiquement
              et le montant est imputé sur le folio du client.
            </p>
          </div>
        </div>
        <Button>
          <Plus className="mr-2 h-4 w-4" />
          Nouvelle déclaration
        </Button>
      </header>

      <Card>
        <CardHeader>
          <CardTitle>Consommations récentes</CardTitle>
          <CardDescription>Toutes les déclarations, par chambre.</CardDescription>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={consumptions.data ?? []}
            columns={[
              {
                key: "date",
                header: "Date",
                cell: (row) => <span className="text-sm text-ink-700">{formatDate(row.declared_at)}</span>,
              },
              {
                key: "room",
                header: "Chambre",
                cell: (row) => (
                  <span className="text-sm font-mono text-ink-700">
                    {row.room_id.slice(0, 8)}
                  </span>
                ),
              },
              {
                key: "amount",
                header: "Montant",
                align: "right",
                cell: (row) => {
                  const total = row.consumptions.reduce(
                    (acc, c) => acc + parseFloat(c.amount),
                    0,
                  );
                  return (
                    <span className="font-medium text-ink-900">
                      {fx.formatBase(total)}
                    </span>
                  );
                },
              },
              {
                key: "posted",
                header: "Folio",
                cell: (row) =>
                  row.posted_to_folio_at ? (
                    <Badge variant="success">Imputé</Badge>
                  ) : (
                    <Badge variant="warning">En attente</Badge>
                  ),
              },
            ]}
            emptyState={
              <div className="flex flex-col items-center gap-3 py-12">
                <Wine className="h-8 w-8 text-ink-300" />
                <p className="font-medium text-ink-900">Aucune consommation</p>
                <p className="text-sm text-ink-500">
                  Les déclarations apparaissent ici après le passage de la gouvernante.
                </p>
              </div>
            }
          />
        </CardContent>
      </Card>
    </main>
  );
}
