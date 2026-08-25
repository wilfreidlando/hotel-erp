"use client";

/**
 * M34 Lot H — Stock item categories (hierarchical, 2 levels).
 *
 * Operator workflow: create a parent category (e.g. "Boissons"),
 * then create sub-categories (e.g. "Boissons alcoolisées", "Softs")
 * underneath. The third level is rejected server-side.
 */

import * as React from "react";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Badge, Breadcrumbs, PageHeader, Input,
  ConfirmDialog,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { Plus, FolderTree, Trash2 } from "lucide-react";
import {
  useStockItemCategories,
  useCreateStockItemCategory,
  useDeleteStockItemCategory,
} from "../hooks";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  STOCK_ITEM_KIND_LABEL,
  STOCK_ITEM_KIND_VARIANT,
} from "@/presentation/status/status-registry";
import type { StockItemCategory, StockItemKind } from "@hotel-erp/domain-types";

const KINDS: Array<{ value: StockItemKind; label: string }> = (
  Object.keys(STOCK_ITEM_KIND_LABEL) as StockItemKind[]
).map((k) => ({ value: k, label: STOCK_ITEM_KIND_LABEL[k] }));

export function CategoryListPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const categories = useStockItemCategories(establishmentId);
  const create = useCreateStockItemCategory();
  const remove = useDeleteStockItemCategory();
  const toast = useToast();

  const [createOpen, setCreateOpen] = React.useState(false);
  const [confirmDelete, setConfirmDelete] = React.useState<StockItemCategory | null>(null);

  const [form, setForm] = React.useState<{
    code: string;
    name: string;
    kind: StockItemKind;
    parent_id: string;
  }>({
    code: "",
    name: "",
    kind: "FOOD",
    parent_id: "",
  });

  const resetForm = () =>
    setForm({ code: "", name: "", kind: "FOOD", parent_id: "" });

  const handleCreate = async () => {
    if (!form.code || !form.name) {
      toast.error("Code et nom obligatoires.");
      return;
    }
    try {
      await create.mutateAsync({
        establishment_id: establishmentId,
        code: form.code,
        name: form.name,
        kind: form.kind,
        parent_id: form.parent_id || null,
      });
      resetForm();
      setCreateOpen(false);
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  const handleDelete = async () => {
    if (!confirmDelete) return;
    try {
      await remove.mutateAsync(confirmDelete.id);
      setConfirmDelete(null);
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  };

  // Build a hierarchical view: parents first, then their children.
  const all = categories.data?.data ?? [];
  const parents = all.filter((c) => c.parent_id === null);
  const childrenOf = (id: string) => all.filter((c) => c.parent_id === id);

  return (
    <div className="space-y-6">
      <Breadcrumbs
        items={[
          { label: "Stocks", href: "/inventory" },
          { label: "Catégories" },
        ]}
        className="mb-3"
      />

      <PageHeader
        kicker="Catégories d'articles"
        title="Catégories"
        description="Taxonomie interne à deux niveaux pour regrouper les articles."
        actions={
          <Button variant="primary" onClick={() => setCreateOpen((v) => !v)}>
            <Plus className="mr-2 h-4 w-4" />
            Nouvelle catégorie
          </Button>
        }
      />

      {createOpen && (
        <Card>
          <CardHeader>
            <CardTitle>Créer une catégorie</CardTitle>
            <CardDescription>
              Hiérarchie à deux niveaux. Une sous-catégorie ne peut pas avoir
              elle-même d'enfant.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div>
                <label className="mb-2 block text-sm font-medium text-ink-700">
                  Code
                </label>
                <Input
                  value={form.code}
                  onChange={(e) => setForm((f) => ({ ...f, code: e.target.value }))}
                  placeholder="ex: BOISSONS"
                  maxLength={32}
                />
              </div>
              <div>
                <label className="mb-2 block text-sm font-medium text-ink-700">
                  Nom
                </label>
                <Input
                  value={form.name}
                  onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
                  placeholder="ex: Boissons"
                  maxLength={128}
                />
              </div>
              <div>
                <label className="mb-2 block text-sm font-medium text-ink-700">
                  Type
                </label>
                <select
                  value={form.kind}
                  onChange={(e) => setForm((f) => ({ ...f, kind: e.target.value as StockItemKind }))}
                  className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
                >
                  {KINDS.map((k) => (
                    <option key={k.value} value={k.value}>{k.label}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="mb-2 block text-sm font-medium text-ink-700">
                  Catégorie parente (optionnel)
                </label>
                <select
                  value={form.parent_id}
                  onChange={(e) => setForm((f) => ({ ...f, parent_id: e.target.value }))}
                  className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
                >
                  <option value="">— Racine —</option>
                  {parents.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name}
                    </option>
                  ))}
                </select>
              </div>
            </div>
            <div className="mt-4 flex justify-end gap-2">
              <Button variant="outline" onClick={() => { resetForm(); setCreateOpen(false); }}>
                Annuler
              </Button>
              <Button
                variant="primary"
                onClick={handleCreate}
                disabled={create.isPending}
                isLoading={create.isPending}
              >
                Créer
              </Button>
            </div>
          </CardContent>
        </Card>
      )}

      <Card>
        <CardHeader>
          <CardTitle>Taxonomie</CardTitle>
          <CardDescription>
            Catégories racines et leurs sous-catégories.
          </CardDescription>
        </CardHeader>
        <CardContent>
          {categories.isLoading ? (
            <p className="text-sm text-ink-500">Chargement…</p>
          ) : parents.length === 0 ? (
            <p className="text-sm italic text-ink-400">
              Aucune catégorie. Créez-en une pour commencer.
            </p>
          ) : (
            <ul className="space-y-4">
              {parents.map((p) => (
                <li key={p.id} className="rounded-md border border-ink-100 p-3">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                      <FolderTree className="h-4 w-4 text-ink-400" />
                      <div>
                        <p className="font-medium text-ink-900">{p.name}</p>
                        <p className="text-xs text-ink-500">
                          <span className="font-mono">{p.code}</span>
                          {" · "}
                          <Badge variant={STOCK_ITEM_KIND_VARIANT[p.kind] ?? "muted"}>
                            {STOCK_ITEM_KIND_LABEL[p.kind]}
                          </Badge>
                          {" · "}
                          {p.items_count ?? 0} article(s)
                        </p>
                      </div>
                    </div>
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => setConfirmDelete(p)}
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  </div>
                  {childrenOf(p.id).length > 0 && (
                    <ul className="mt-3 ml-7 space-y-2 border-l border-ink-100 pl-4">
                      {childrenOf(p.id).map((c) => (
                        <li
                          key={c.id}
                          className="flex items-center justify-between"
                        >
                          <div>
                            <p className="text-sm text-ink-700">{c.name}</p>
                            <p className="text-xs text-ink-500">
                              <span className="font-mono">{c.code}</span>
                              {" · "}
                              {c.items_count ?? 0} article(s)
                            </p>
                          </div>
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setConfirmDelete(c)}
                          >
                            <Trash2 className="h-4 w-4" />
                          </Button>
                        </li>
                      ))}
                    </ul>
                  )}
                </li>
              ))}
            </ul>
          )}
        </CardContent>
      </Card>

      <ConfirmDialog
        open={!!confirmDelete}
        title="Supprimer cette catégorie ?"
        description={
          confirmDelete
            ? `« ${confirmDelete.name} » — suppression définitive. Impossible si elle a des articles ou des sous-catégories.`
            : ""
        }
        confirmLabel="Supprimer"
        variant="destructive"
        loading={remove.isPending}
        onConfirm={handleDelete}
        onClose={() => setConfirmDelete(null)}
      />
    </div>
  );
}