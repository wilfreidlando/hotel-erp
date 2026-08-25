"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, StatusBadge,
} from "@/presentation/primitives";
import { Warehouse, MapPin, Plus, ChevronRight } from "lucide-react";
import { useStockWarehouses } from "@/features/inventory/hooks";
import { useToast } from "@/presentation/primitives";
import { ConfirmDialog } from "@/presentation/primitives";
import { useDeleteStockWarehouse } from "../hooks";
import { WAREHOUSE_KIND_LABEL, WAREHOUSE_KIND_VARIANT } from "@/presentation/status/status-registry";
import { friendlyApiMessage } from "@/presentation/use-api-error";

export function WarehouseListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const deleteWh = useDeleteStockWarehouse();
  const toast = useToast();
  const router = useRouter();
  const [confirmDelete, setConfirmDelete] = React.useState<string | null>(null);

  const grouped = (warehouses.data?.data ?? []).reduce<Record<string, NonNullable<typeof warehouses.data>['data']>>((acc, wh) => {
    const key = wh.kind;
    if (!acc[key]) acc[key] = [];
    acc[key].push(wh);
    return acc;
  }, {} as Record<string, NonNullable<typeof warehouses.data>['data'][number][]>);

  return (
    <div className="space-y-6">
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
              {WAREHOUSE_KIND_LABEL[kind as keyof typeof WAREHOUSE_KIND_LABEL] ?? kind}
            </h2>
            <Badge variant={WAREHOUSE_KIND_VARIANT[kind as keyof typeof WAREHOUSE_KIND_VARIANT] ?? "muted"}>
              {list.length}
            </Badge>
          </div>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            {list.map((wh) => (
              <Card
                key={wh.id}
                className="group cursor-pointer transition-all hover:border-gold-500 hover:shadow-elevated"
                onClick={() => router.push(`/inventory/warehouses/${wh.id}`)}
              >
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
                    <div className="flex flex-col items-end gap-1">
                      <StatusBadge
                        label={wh.is_active ? "Actif" : "Inactif"}
                        variant={wh.is_active ? "success" : "muted"}
                        dot
                      />
                      <ChevronRight className="h-4 w-4 text-ink-400 transition-transform group-hover:translate-x-1" />
                    </div>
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
                    Type : <strong className="text-ink-700">{WAREHOUSE_KIND_LABEL[kind as keyof typeof WAREHOUSE_KIND_LABEL]}</strong>
                  </p>
                  <div className="mt-3 flex justify-end">
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={(e) => {
                        e.stopPropagation();
                        setConfirmDelete(wh.id);
                      }}
                    >
                      Supprimer
                    </Button>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        </section>
      ))}

      <ConfirmDialog
        open={!!confirmDelete}
        title="Supprimer cet entrepôt ?"
        description="Cette action est irréversible. La suppression est bloquée si l'entrepôt contient encore du stock."
        confirmLabel="Supprimer"
        variant="destructive"
        loading={deleteWh.isPending}
        onConfirm={async () => {
          if (!confirmDelete) return;
          try {
            await deleteWh.mutateAsync(confirmDelete);
            toast.success("Entrepôt supprimé.");
            setConfirmDelete(null);
          } catch (err) {
            toast.error(friendlyApiMessage(err));
          }
        }}
        onClose={() => setConfirmDelete(null)}
      />
    </div>
  );
}