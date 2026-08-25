"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, StatusBadge, PageHeader, DataTable,
  Input, ConfirmDialog,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { formatDateTime, formatQuantity, formatCurrency } from "@/presentation/formatters";
import {
  INVENTORY_COUNT_STATUS_LABEL,
  INVENTORY_COUNT_STATUS_VARIANT,
  WAREHOUSE_KIND_LABEL,
  UNIT_LABEL,
  STOCK_ITEM_KIND_LABEL,
} from "@/presentation/status/status-registry";
import {
  CheckCircle2, ClipboardList, Warehouse, AlertTriangle,
  Check, X, Save, Ban,
} from "lucide-react";
import {
  useInventoryCount,
  useExpectedInventoryItems,
  useSaveInventoryCountLines,
  useValidateInventoryCount,
  useCancelInventoryCount,
  useStockWarehouses,
} from "../hooks";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { ExpectedInventoryItem, UUID } from "@hotel-erp/domain-types";

/**
 * Detail page for an inventory count session.
 *
 * Lot C — the previous version of this page was a read-only display of
 * lines already persisted server-side. Operators had no way to:
 *   1. enter / edit physical quantities;
 *   2. validate a finished count;
 *   3. cancel a count that was started in error.
 *
 * The page now owns the full counting workflow:
 *
 *   DRAFT / IN_PROGRESS        → editable grid, "Enregistrer les lignes",
 *                                "Annuler".
 *   AWAITING_VALIDATION        → read-only summary, "Valider" (manager),
 *                                "Annuler".
 *   VALIDATED                  → immutable read-only summary.
 *   CANCELLED                  → read-only summary.
 *
 * The "expected items" endpoint seeds the grid with every article
 * present in the warehouse (audit M34 Lot C — pre-fill with current
 * stock items). Lines already saved are merged on top of that seed so
 * the operator sees the previously-typed values.
 */
export function InventoryCountDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const toast = useToast();

  const count = useInventoryCount(id);
  const expected = useExpectedInventoryItems(id);
  const warehouses = useStockWarehouses({ establishment_id: establishmentId });
  const saveLines = useSaveInventoryCountLines(id);
  const validate = useValidateInventoryCount();
  const cancel = useCancelInventoryCount();

  const [confirmValidate, setConfirmValidate] = React.useState(false);
  const [confirmCancel, setConfirmCancel] = React.useState(false);

  // Map<stock_item_id, counted_qty> — the operator's in-progress grid.
  const [countedMap, setCountedMap] = React.useState<Record<string, string>>({});
  const [justifMap, setJustifMap] = React.useState<Record<string, string>>({});

  // Seed the grid from the server-side lines (the previous save).
  React.useEffect(() => {
    if (!count.data?.lines) return;
    const next: Record<string, string> = {};
    const nextJustif: Record<string, string> = {};
    for (const l of count.data.lines) {
      next[l.stock_item_id] = l.counted_qty;
      nextJustif[l.stock_item_id] = l.justification ?? "";
    }
    setCountedMap(next);
    setJustifMap(nextJustif);
  }, [count.data?.id, count.data?.lines]);

  const status = count.data?.status ?? "DRAFT";
  const isEditable = status === "DRAFT" || status === "IN_PROGRESS" || status === "AWAITING_VALIDATION";
  const canValidate = status === "AWAITING_VALIDATION";
  const canCancel = status === "DRAFT" || status === "IN_PROGRESS" || status === "AWAITING_VALIDATION";

  if (count.isLoading) {
    return (
      <div className="space-y-6">
        <p className="text-sm text-ink-500">Chargement…</p>
      </div>
    );
  }
  if (!count.data) {
    return (
      <div className="space-y-6">
        <Card>
          <CardContent>
            <p className="text-sm italic text-ink-500">Session introuvable.</p>
            <Link href="/inventory/inventory-counts">
              <Button variant="outline" className="mt-4">Retour à la liste</Button>
            </Link>
          </CardContent>
        </Card>
      </div>
    );
  }

  const c = count.data;
  const warehouse = warehouses.data?.data?.find((w) => w.id === c.warehouse_id);

  // Merge expected items with already-saved lines.
  const expectedRows: Array<{
    item: ExpectedInventoryItem;
    counted: string;
    justification: string;
    variance: number;
  }> = (expected.data?.data ?? []).map((item) => {
    const counted = countedMap[item.stock_item_id] ?? item.theoretical_qty;
    const justification = justifMap[item.stock_item_id] ?? "";
    const variance = Number(counted) - Number(item.theoretical_qty);
    return { item, counted, justification, variance };
  });

  const handleSave = async () => {
    try {
      await saveLines.mutateAsync({
        lines: expectedRows.map((r) => ({
          stock_item_id: r.item.stock_item_id,
          counted_qty: r.counted === "" ? "0" : r.counted,
          justification: r.justification || null,
        })),
      });
      toast.success("Lignes enregistrées.");
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  const handleValidate = async () => {
    try {
      await saveLines.mutateAsync({
        lines: expectedRows.map((r) => ({
          stock_item_id: r.item.stock_item_id,
          counted_qty: r.counted === "" ? "0" : r.counted,
          justification: r.justification || null,
        })),
      });
      await validate.mutateAsync(id);
      setConfirmValidate(false);
      toast.success("Inventaire validé. Stock recalé.");
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  const handleCancel = async () => {
    try {
      await cancel.mutateAsync(id);
      setConfirmCancel(false);
      toast.success("Inventaire annulé.");
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  return (
    <div className="space-y-6">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Inventaires", href: "/inventory/inventory-counts" },
          { label: c.reference },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Inventaire physique"
        title={c.reference}
        description={`Démarré le ${formatDateTime(c.started_at)}`}
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <StatusBadge
              label={INVENTORY_COUNT_STATUS_LABEL[c.status] ?? c.status}
              variant={INVENTORY_COUNT_STATUS_VARIANT[c.status]}
              dot
            />
            {isEditable && (
              <Button
                variant="outline"
                onClick={handleSave}
                disabled={saveLines.isPending}
                isLoading={saveLines.isPending}
              >
                <Save className="mr-2 h-4 w-4" />
                Enregistrer les lignes
              </Button>
            )}
            {canCancel && (
              <Button
                variant="outline"
                onClick={() => setConfirmCancel(true)}
              >
                <Ban className="mr-2 h-4 w-4" />
                Annuler
              </Button>
            )}
            {canValidate && (
              <Button
                variant="primary"
                onClick={() => setConfirmValidate(true)}
                disabled={validate.isPending}
                isLoading={validate.isPending}
              >
                <Check className="mr-2 h-4 w-4" />
                Valider
              </Button>
            )}
          </div>
        }
      />

      {status === "VALIDATED" && (
        <Card className="mb-6 border-l-4 border-l-emerald-500 bg-emerald-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <CheckCircle2 className="h-5 w-5 text-emerald-700" />
              <div>
                <p className="font-medium text-emerald-900">Inventaire validé</p>
                <p className="text-sm text-emerald-700">
                  Les écarts ont été appliqués au stock sous forme de mouvements
                  d'ajustement. Cet inventaire est désormais immuable.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {status === "CANCELLED" && (
        <Card className="mb-6 border-l-4 border-l-ruby-500 bg-ruby-50">
          <CardContent>
            <div className="flex items-center gap-3">
              <X className="h-5 w-5 text-ruby-700" />
              <div>
                <p className="font-medium text-ruby-900">Inventaire annulé</p>
                <p className="text-sm text-ruby-700">
                  Aucune écriture n'a été générée. Démarrez une nouvelle session pour reprendre le comptage.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Entrepôt</p>
            <p className="mt-3 font-medium text-ink-900">{warehouse?.name ?? "—"}</p>
            {warehouse && (
              <p className="text-xs text-ink-500">{WAREHOUSE_KIND_LABEL[warehouse.kind]}</p>
            )}
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Articles attendus</p>
            <p className="mt-3 font-display text-2xl text-ink-900">
              {expectedRows.length}
            </p>
            <p className="text-xs text-ink-500">
              {c.lines.length} saisis
            </p>
          </CardContent>
        </Card>
        <Card variant={c.total_variance_cost !== "0.00" ? "gold" : "default"}>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">Écart total</p>
            <p className={`mt-3 font-display text-2xl ${
              Number(c.total_variance_cost) === 0 ? "text-ink-900"
              : Number(c.total_variance_cost) < 0 ? "text-ruby-700" : "text-emerald-700"
            }`}>
              {formatCurrency(c.total_variance_cost)}
            </p>
            <p className="text-xs text-ink-500">
              Coût valorisé des écarts
            </p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Grille de comptage</CardTitle>
          <CardDescription>
            Saisissez les quantités physiques comptées dans l'entrepôt. Les écarts significatifs
            doivent être justifiés (motif : casse, erreur de saisie, vol, péremption…).
          </CardDescription>
        </CardHeader>
        <CardContent>
          {expected.isLoading ? (
            <p className="text-sm text-ink-500">Chargement des articles…</p>
          ) : expectedRows.length === 0 ? (
            <div className="flex flex-col items-center gap-3 py-12">
              <ClipboardList className="h-8 w-8 text-ink-300" />
              <p className="text-sm italic text-ink-400">
                Aucun article présent dans cet entrepôt. Vérifiez que des articles y sont bien stockés.
              </p>
            </div>
          ) : (
            <DataTable
              rowKey={(r) => r.item.stock_item_id}
              rows={expectedRows}
              columns={[
                {
                  key: "item",
                  header: "Article",
                  cell: (row) => (
                    <div>
                      <p className="font-medium text-ink-900">{row.item.name}</p>
                      <p className="text-xs text-ink-500">
                        {STOCK_ITEM_KIND_LABEL[row.item.kind as keyof typeof STOCK_ITEM_KIND_LABEL] ?? row.item.kind}
                        {" · "}
                        <span className="font-mono">{row.item.sku}</span>
                      </p>
                    </div>
                  ),
                },
                {
                  key: "theoretical",
                  header: "Théorique",
                  align: "right",
                  cell: (row) => (
                    <span className="text-sm text-ink-700">
                      {formatQuantity(row.item.theoretical_qty, UNIT_LABEL[row.item.unit as keyof typeof UNIT_LABEL])}
                    </span>
                  ),
                },
                {
                  key: "counted",
                  header: "Compté",
                  align: "right",
                  cell: (row) => (
                    <Input
                      type="number"
                      step="0.001"
                      min="0"
                      value={row.counted}
                      disabled={!isEditable}
                      onChange={(e) => setCountedMap((m) => ({
                        ...m,
                        [row.item.stock_item_id]: e.target.value,
                      }))}
                      className="ml-auto w-32 text-right"
                    />
                  ),
                },
                {
                  key: "variance",
                  header: "Écart",
                  align: "right",
                  cell: (row) => {
                    if (row.variance === 0) {
                      return <span className="text-sm text-ink-400">—</span>;
                    }
                    return (
                      <span className={`inline-flex items-center gap-1 font-medium ${
                        row.variance > 0 ? "text-emerald-700" : "text-ruby-700"
                      }`}>
                        {row.variance > 0 ? "+" : ""}
                        {formatQuantity(row.variance.toString(), UNIT_LABEL[row.item.unit as keyof typeof UNIT_LABEL])}
                      </span>
                    );
                  },
                },
                {
                  key: "justification",
                  header: "Justification",
                  cell: (row) => (
                    <Input
                      type="text"
                      maxLength={255}
                      value={row.justification}
                      disabled={!isEditable}
                      onChange={(e) => setJustifMap((m) => ({
                        ...m,
                        [row.item.stock_item_id]: e.target.value,
                      }))}
                      placeholder={Math.abs(row.variance) > 0.0005 ? "Justifier l'écart" : ""}
                      className="w-full"
                    />
                  ),
                },
              ]}
            />
          )}
        </CardContent>
      </Card>

      {c.notes && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle>Notes</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">{c.notes}</p>
          </CardContent>
        </Card>
      )}

      <ConfirmDialog
        open={confirmValidate}
        title="Valider cet inventaire ?"
        description={
          <span>
            Cette action est <strong>irréversible</strong>. Les écarts seront
            convertis en mouvements d'ajustement appliquant le stock théorique
            au stock physique compté. Une justification est recommandée pour
            chaque écart significatif.
          </span>
        }
        confirmLabel="Valider définitivement"
        variant="destructive"
        loading={validate.isPending || saveLines.isPending}
        onConfirm={handleValidate}
        onClose={() => setConfirmValidate(false)}
      />

      <ConfirmDialog
        open={confirmCancel}
        title="Annuler cette session ?"
        description="Aucun mouvement d'ajustement ne sera créé. Vous pourrez démarrer une nouvelle session par la suite."
        confirmLabel="Annuler la session"
        variant="destructive"
        loading={cancel.isPending}
        onConfirm={handleCancel}
        onClose={() => setConfirmCancel(false)}
      />
    </div>
  );
}