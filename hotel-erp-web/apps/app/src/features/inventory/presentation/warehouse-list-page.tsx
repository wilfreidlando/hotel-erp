"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, StatusBadge,
} from "@/presentation/primitives";
import { Warehouse, MapPin, Plus, ArrowRight, Package } from "lucide-react";
import { useStockWarehouses } from "@/features/inventory/hooks";
import { WAREHOUSE_KIND_LABELS } from "@/presentation/formatters";

export function WarehouseListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });

  const grouped = (warehouses.data?.data ?? []).reduce<Record<string, NonNullable<typeof warehouses.data>['data']>>((acc, wh) => {
    const key = wh.kind;
    if (!acc[key]) acc[key] = [];
    acc[key].push(wh);
    return acc;
  }, {} as Record<string, NonNullable<typeof warehouses.data>['data'][number][]>);

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Entrepôts" },
        ]}
        className="mb-3"
      />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="font-display text-display-md text-ink-900">Entrepôts</h1>
          <p className="mt-3 max-w-2xl text-sm text-ink-500">
            Lieux de stockage physique. Chaque entrepôt appartient à un type (cuisine, bar, technique).
            <strong className="text-ink-700"> Règle :</strong> un plat n'est jamais servi depuis le bar et inversement.
          </p>
        </div>
      </header>

      {warehouses.isLoading && (
        <Card>
          <CardContent>
            <p className="text-sm text-ink-500">Chargement…</p>
          </CardContent>
        </Card>
      )}

      {Object.keys(grouped).length === 0 && !warehouses.isLoading && (
        <Card>
          <CardContent>
            <div className="flex flex-col items-center gap-4 py-12 text-center">
              <div className="rounded-full bg-canvas-subtle p-4">
                <Warehouse className="h-8 w-8 text-ink-400" />
              </div>
              <div>
                <p className="font-medium text-ink-900">Aucun entrepôt pour le moment</p>
                <p className="mt-1 text-sm text-ink-500">
                  Les entrepôts sont créés automatiquement à l'activation de l'établissement.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {Object.entries(grouped).map(([kind, list]) => (
        <section key={kind} className="mb-8">
          <div className="mb-3 flex items-center gap-2">
            <h2 className="font-display text-lg font-medium text-ink-900">
              {WAREHOUSE_KIND_LABELS[kind] ?? kind}
            </h2>
            <Badge variant="muted">{list.length}</Badge>
          </div>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            {list.map((wh) => (
              <Card key={wh.id} className="group transition-all hover:shadow-elevated">
                <CardHeader>
                  <div className="flex items-start justify-between">
                    <div className="flex items-start gap-3">
                      <div className="rounded-md bg-canvas-subtle p-2 text-ink-700">
                        <Warehouse className="h-5 w-5" />
                      </div>
                      <div>
                        <CardTitle>{wh.name}</CardTitle>
                        <p className="mt-1 text-xs text-ink-500">Code {wh.code}</p>
                      </div>
                    </div>
                    <StatusBadge
                      label={wh.is_active ? "Actif" : "Inactif"}
                      variant={wh.is_active ? "success" : "muted"}
                      dot
                    />
                  </div>
                </CardHeader>
                <CardContent>
                  {wh.address && (
                    <div className="flex items-center gap-2 text-sm text-ink-500">
                      <MapPin className="h-3.5 w-3.5" />
                      {wh.address}
                    </div>
                  )}
                  <p className="mt-2 text-xs text-ink-500">
                    Type : <strong className="text-ink-700">{WAREHOUSE_KIND_LABELS[kind]}</strong>
                  </p>
                </CardContent>
              </Card>
            ))}
          </div>
        </section>
      ))}
    </main>
  );
}
