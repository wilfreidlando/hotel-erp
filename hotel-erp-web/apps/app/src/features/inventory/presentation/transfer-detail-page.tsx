"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Breadcrumbs, StatusBadge, PageHeader, DataTable,
  Button, ConfirmDialog,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { formatDateTime, formatQuantity } from "@/presentation/formatters";
import {
  WAREHOUSE_KIND_LABEL,
  UNIT_LABEL,
  STOCK_TRANSFER_STATUS_LABEL,
  STOCK_TRANSFER_STATUS_VARIANT,
} from "@/presentation/status/status-registry";
import { ArrowLeftRight, ArrowDownRight, Ban } from "lucide-react";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  useStockTransfer,
  useStockWarehouses,
  useStockItem,
  useCancelStockTransfer,
} from "../hooks";
import type { UUID } from "@hotel-erp/domain-types";

export function TransferDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const toast = useToast();
  const transfer = useStockTransfer(id);
  const warehouses = useStockWarehouses({ establishment_id: session?.establishmentId ?? "" });
  const cancel = useCancelStockTransfer();
  const [confirmCancel, setConfirmCancel] = React.useState(false);

  if (transfer.isLoading) {
    return <p className="text-sm text-ink-500">Chargement…</p>;
  }
  if (!transfer.data) {
    return <p className="text-sm italic text-ink-500">Transfert introuvable.</p>;
  }

  const t = transfer.data;
  const sourceWh = warehouses.data?.data?.find((w) => w.id === t.source_warehouse_id);
  const targetWh = warehouses.data?.data?.find((w) => w.id === t.target_warehouse_id);

  const handleCancel = async () => {
    try {
      await cancel.mutateAsync(id);
      setConfirmCancel(false);
      toast.success("Transfert annulé.");
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  return (
    <div className="space-y-6 max-w-5xl">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Transferts", href: "/inventory/transfers" },
          { label: t.reference },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Transfert inter-magasins"
        title={t.reference}
        description={`Effectué le ${formatDateTime(t.requested_at)}`}
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <StatusBadge
              label={STOCK_TRANSFER_STATUS_LABEL[t.status] ?? t.status}
              variant={STOCK_TRANSFER_STATUS_VARIANT[t.status]}
              dot
            />
            {t.status === "DRAFT" && (
              <Button variant="outline" onClick={() => setConfirmCancel(true)}>
                <Ban className="mr-2 h-4 w-4" />
                Annuler
              </Button>
            )}
          </div>
        }
      />

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Entrepôts</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 gap-4 md:grid-cols-[1fr_auto_1fr]">
            <div className="rounded-md bg-canvas-subtle p-4">
              <p className="text-xs text-ink-500">Source</p>
              <p className="font-medium text-ink-900">{sourceWh?.name ?? "—"}</p>
              {sourceWh && <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[sourceWh.kind]}</p>}
            </div>
            <div className="flex items-center justify-center">
              <ArrowLeftRight className="h-5 w-5 text-ink-400" />
            </div>
            <div className="rounded-md bg-canvas-subtle p-4">
              <p className="text-xs text-ink-500">Destination</p>
              <p className="font-medium text-ink-900">{targetWh?.name ?? "—"}</p>
              {targetWh && <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[targetWh.kind]}</p>}
            </div>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Articles transférés</CardTitle>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={t.lines}
            columns={[
              {
                key: "item",
                header: "Article",
                cell: (row) => <ItemCell stockItemId={row.stock_item_id} />,
              },
              {
                key: "qty",
                header: "Quantité",
                align: "right",
                cell: (row) => <ItemQuantity stockItemId={row.stock_item_id} quantity={row.quantity} />,
              },
              {
                key: "lot",
                header: "Lot",
                cell: (row) => (
                  <span className="text-xs text-ink-500">{row.lot_reference ?? "—"}</span>
                ),
              },
            ]}
          />
        </CardContent>
      </Card>

      {t.reason && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle>Motif</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{t.reason}</p>
          </CardContent>
        </Card>
      )}

      <ConfirmDialog
        open={confirmCancel}
        title="Annuler ce transfert ?"
        description="Un transfert annulé ne génère aucune écriture de stock."
        confirmLabel="Annuler"
        variant="destructive"
        loading={cancel.isPending}
        onConfirm={handleCancel}
        onClose={() => setConfirmCancel(false)}
      />
    </div>
  );
}

function ItemCell({ stockItemId }: { stockItemId: UUID }) {
  const item = useStockItem(stockItemId);
  return (
    <Link href={`/inventory/items/${stockItemId}`} className="hover:text-gold-700">
      <p className="font-medium text-ink-900">{item.data?.name ?? "Article"}</p>
      <p className="text-xs text-ink-500">{item.data?.sku}</p>
    </Link>
  );
}

function ItemQuantity({ stockItemId, quantity }: { stockItemId: UUID; quantity: string }) {
  const it = useStockItem(stockItemId);
  return (
    <span className="inline-flex items-center gap-1 font-medium text-ink-900">
      <ArrowDownRight className="h-3.5 w-3.5 text-ruby-700" />
      {formatQuantity(quantity, it.data ? UNIT_LABEL[it.data.unit] : "UNIT")}
    </span>
  );
}