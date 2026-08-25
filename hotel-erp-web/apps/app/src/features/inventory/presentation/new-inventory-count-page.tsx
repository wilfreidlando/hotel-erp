"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, Input,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { ArrowRight, Warehouse } from "lucide-react";
import {
  useStockWarehouses, useCreateInventoryCount,
} from "@/features/inventory/hooks";
import { WAREHOUSE_KIND_LABEL } from "@/presentation/status/status-registry";
import { friendlyApiMessage } from "@/presentation/use-api-error";

export function NewInventoryCountPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const create = useCreateInventoryCount();
  const router = useRouter();
  const toast = useToast();
  const [selected, setSelected] = React.useState<string>("");
  const [notes, setNotes] = React.useState("");

  const handleStart = async () => {
    if (!selected) return;
    try {
      const result = await create.mutateAsync({
        establishment_id: establishmentId,
        warehouse_id: selected,
        notes: notes || null,
      });
      router.push(`/inventory/inventory-counts/${result.id}`);
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  return (
    <div className="space-y-6 max-w-3xl">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Inventaires", href: "/inventory/inventory-counts" },
          { label: "Nouveau" },
        ]}
        className="mb-3"
      />

      <PageHeader
        title="Démarrer un inventaire"
        description="Choisissez l'entrepôt à inventorier. Vous saisirez ensuite les quantités physiques article par article."
      />

      <Card>
        <CardHeader>
          <CardTitle>Entrepôt cible</CardTitle>
          <CardDescription>
            L'inventaire sera limité aux articles présents dans cet entrepôt.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
            {(warehouses.data?.data ?? []).length === 0 && !warehouses.isLoading && (
              <p className="col-span-full text-sm italic text-ink-400">
                Aucun entrepôt actif disponible. Créez un entrepôt avant de démarrer un inventaire.
              </p>
            )}
            {warehouses.data?.data?.map((wh) => (
              <button
                key={wh.id}
                type="button"
                onClick={() => setSelected(wh.id)}
                className={`flex items-center gap-3 rounded-lg border p-4 text-left transition-all ${
                  selected === wh.id
                    ? "border-gold-500 bg-gold-50"
                    : "border-ink-100 hover:border-ink-300"
                }`}
              >
                <div className="rounded-md bg-canvas-subtle p-2">
                  <Warehouse className="h-5 w-5 text-ink-700" />
                </div>
                <div className="flex-1">
                  <p className="font-medium text-ink-900">{wh.name}</p>
                  <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[wh.kind]}</p>
                </div>
                {selected === wh.id && (
                  <span className="text-gold-600">✓</span>
                )}
              </button>
            ))}
          </div>
        </CardContent>
      </Card>

      <Card className="mt-6">
        <CardHeader>
          <CardTitle>Notes (optionnel)</CardTitle>
        </CardHeader>
        <CardContent>
          <textarea
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder="Motif de l'inventaire, équipe, contexte…"
            rows={3}
            className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
          />
        </CardContent>
      </Card>

      <div className="mt-6 flex justify-end gap-3">
        <Link href="/inventory/inventory-counts">
          <Button variant="outline">Annuler</Button>
        </Link>
        <Button
          variant="primary"
          onClick={handleStart}
          disabled={!selected || create.isPending}
          isLoading={create.isPending}
        >
          Démarrer l'inventaire
          <ArrowRight className="ml-2 h-4 w-4" />
        </Button>
      </div>
    </div>
  );
}