"use client";

/**
 * StockMovementDialog — Sprint F5-T1 + audit M34 Lot A.
 *
 * Modal for recording a stock movement directly from the UI. The
 * earlier version was a UI-only stub (`console.info("TODO backend
 * call")`); this version actually posts to the server through
 * `useRecordStockMovement`.
 *
 * Workflow:
 *  1. Operator picks a movement type. Some types pre-fill sensible
 *     defaults (sign, default warehouse, default supplier).
 *  2. Operator picks an item, a warehouse, and a quantity.
 *  3. On submit, the hook posts a `RecordStockMovementInput` whose
 *     `quantity` is signed per the type. The server enforces:
 *       - idempotence on `stock_operation_id`
 *       - sufficient stock unless `INVENTORY_ADJUSTMENT` (or when
 *         `allow_negative` is enabled for that type — see ADR-0029 §5).
 *
 * UX choices:
 *  - The dialog owns the search state for items (no N+1 against the
 *    server — it streams as the user types, debounced).
 *  - When the operator picks a `StockItem` that has a
 *    `default_warehouse_id`, the warehouse field pre-fills.
 *  - For `WASTAGE` / `INVENTORY_ADJUSTMENT(−)` / `RETURN_TO_SUPPLIER`,
 *    quantity is rendered as a positive input and the dialog computes
 *    the signed value, to spare the operator from thinking about signs.
 *  - For perishable items (`track_lots` true), the dialog reveals the
 *    `lot_reference` + `expiry_date` fields.
 */

import * as React from "react";
import { useForm, Controller, useController } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import {
  Button,
  Input,
  Select,
  Modal,
  Field,
  Textarea,
} from "@/presentation/primitives";
import { useToast } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  recordStockMovementSchema,
  type RecordStockMovementFormValues,
} from "../schemas/inventory.schema";
import { useRecordStockMovement, useStockItemLots } from "../hooks";
import { cn } from "@hotel-erp/utils";
import type { UUID } from "@hotel-erp/domain-types";

const MOVEMENT_TYPES: Array<{
  value: RecordStockMovementFormValues["type"];
  label: string;
  /** If true, quantity is rendered as a positive input and the dialog negates it for the API. */
  absQuantity: boolean;
}> = [
  { value: "PURCHASE_RECEIPT", label: "Réception fournisseur", absQuantity: false },
  { value: "SALE_CONSUMPTION", label: "Consommation POS", absQuantity: true },
  { value: "MINIBAR_CONSUMPTION", label: "Minibar", absQuantity: true },
  { value: "MAINTENANCE_CONSUMPTION", label: "Maintenance", absQuantity: true },
  { value: "ROOM_SERVICE_CONSUMPTION", label: "Room service", absQuantity: true },
  { value: "TRANSFER_OUT", label: "Transfert sortant", absQuantity: true },
  { value: "TRANSFER_IN", label: "Transfert entrant", absQuantity: false },
  { value: "INVENTORY_ADJUSTMENT", label: "Ajustement inventaire", absQuantity: false },
  { value: "WASTAGE", label: "Perte / casse", absQuantity: true },
  { value: "RETURN_TO_SUPPLIER", label: "Retour fournisseur", absQuantity: true },
  { value: "OPENING_BALANCE", label: "Stock initial", absQuantity: false },
];

interface Props {
  open: boolean;
  onClose: () => void;
  /** Pre-selected item — typically when the dialog is launched from a StockItem detail page. */
  stockItemId?: UUID;
  /** Pre-selected warehouse. */
  warehouseId?: UUID;
  /** Optional callback fired after a successful submission. */
  onSuccess?: () => void;
}

export function StockMovementDialog({
  open,
  onClose,
  stockItemId,
  warehouseId,
  onSuccess,
}: Props) {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";
  const toast = useToast();
  const recordMovement = useRecordStockMovement();

  const {
    register,
    handleSubmit,
    control,
    reset,
    watch,
    setValue,
    formState: { errors, isSubmitting, isValid },
  } = useForm<RecordStockMovementFormValues>({
    resolver: zodResolver(recordStockMovementSchema),
    defaultValues: {
      stock_item_id: stockItemId ?? "",
      warehouse_id: warehouseId ?? "",
      type: "INVENTORY_ADJUSTMENT",
      quantity: 0,
      unit_cost: 0,
      reason: undefined,
      lot_reference: null,
      expiry_date: null,
    },
    mode: "onChange",
  });

  const selectedType = watch("type");
  const selectedItemId = watch("stock_item_id");
  const selectedWarehouseId = watch("warehouse_id");
  const lotController = useController({ name: "lot_reference", control });
  const lotField = { value: lotController.field.value, onChange: lotController.field.onChange };

  // Reset state on open/close. Avoids carrying stale values between sessions.
  React.useEffect(() => {
    if (open) {
      reset({
        stock_item_id: stockItemId ?? "",
        warehouse_id: warehouseId ?? "",
        type: "INVENTORY_ADJUSTMENT",
        quantity: 0,
        unit_cost: 0,
        reason: undefined,
        lot_reference: null,
        expiry_date: null,
      });
    }
  }, [open, reset, stockItemId, warehouseId]);

  // Search-as-you-type for items. Debounced 250 ms to avoid spamming the API.
  const [search, setSearch] = React.useState("");
  const [debouncedSearch, setDebouncedSearch] = React.useState("");
  React.useEffect(() => {
    const t = window.setTimeout(() => setDebouncedSearch(search.trim()), 250);
    return () => window.clearTimeout(t);
  }, [search]);

  const itemsQuery = useQuery({
    queryKey: ["inventory-items-for-movement", establishmentId, debouncedSearch],
    enabled: !!session && open,
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItems({
        establishment_id: establishmentId,
        search: debouncedSearch || undefined,
        per_page: 50,
      });
    },
    staleTime: 10_000,
  });

  // Warehouses (active only).
  const warehousesQuery = useQuery({
    queryKey: ["inventory-warehouses-for-movement", establishmentId],
    enabled: !!session && open,
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listWarehouses({
        establishment_id: establishmentId,
        per_page: 100,
      });
    },
    staleTime: 30_000,
  });

  // The currently selected item, used to determine if lot/expiry should be shown.
  const selectedItem = React.useMemo(() => {
    return itemsQuery.data?.data?.find((i) => i.id === selectedItemId) ?? null;
  }, [itemsQuery.data, selectedItemId]);

  // Auto-fill warehouse when the selected item has a default warehouse and the
  // operator has not yet chosen one.
  React.useEffect(() => {
    if (!selectedItem?.default_warehouse_id) return;
    if (selectedWarehouseId) return;
    setValue("warehouse_id", selectedItem.default_warehouse_id, {
      shouldDirty: false,
      shouldValidate: true,
    });
  }, [selectedItem, selectedWarehouseId, setValue]);

  const absQuantity = MOVEMENT_TYPES.find((t) => t.value === selectedType)?.absQuantity ?? false;

  const onSubmit = handleSubmit(async (values) => {
    if (!establishmentId) {
      toast.error("Aucun établissement actif.");
      return;
    }
    // Compute the signed quantity depending on the type.
    const signedQty = absQuantity ? -Math.abs(values.quantity) : values.quantity;
    try {
      await recordMovement.mutateAsync({
        establishment_id: establishmentId,
        stock_item_id: values.stock_item_id,
        warehouse_id: values.warehouse_id,
        type: values.type,
        quantity: signedQty.toString(),
        unit_cost: values.unit_cost ? values.unit_cost.toString() : "0",
        reason: values.reason || null,
        lot_reference: values.lot_reference ?? null,
        expiry_date: values.expiry_date ?? null,
      });
      toast.success("Mouvement enregistré.");
      onSuccess?.();
      onClose();
    } catch (err) {
      toast.error(friendlyApiMessage(err));
    }
  });

  return (
    <Modal open={open} onClose={onClose} size="lg" title="Mouvement de stock">
      <form onSubmit={onSubmit} className="space-y-4 px-6 py-4">
        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
          <Field label="Type de mouvement" required>
            <Select
              {...register("type")}
              className={cn("mt-1 w-full", errors.type && "border-ruby-300")}
            >
              {MOVEMENT_TYPES.map((t) => (
                <option key={t.value} value={t.value}>
                  {t.label}
                </option>
              ))}
            </Select>
          </Field>

          <Field label={absQuantity ? "Quantité (sortie)" : "Quantité (signée)"} required>
            <Input
              type="number"
              step="0.001"
              {...register("quantity", { valueAsNumber: true })}
              className={cn("mt-1 w-full", errors.quantity && "border-ruby-300")}
            />
            {errors.quantity && (
              <p className="mt-1 text-xs text-ruby-600">{errors.quantity.message}</p>
            )}
            {absQuantity && (
              <p className="mt-1 text-xs text-ink-500">
                Sera enregistré comme <strong>négatif</strong> (sortie).
              </p>
            )}
          </Field>
        </div>

        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
          <Field label="Article" required>
            <Controller
              control={control}
              name="stock_item_id"
              render={({ field }) => (
                <ItemPicker
                  value={field.value}
                  onChange={field.onChange}
                  search={search}
                  onSearchChange={setSearch}
                  options={
                    itemsQuery.data?.data?.map((i) => ({
                      value: i.id,
                      label: `${i.name} (${i.sku})`,
                    })) ?? []
                  }
                  loading={itemsQuery.isFetching}
                  error={errors.stock_item_id?.message}
                />
              )}
            />
            {selectedItem && (
              <p className="mt-1 text-xs text-ink-500">
                {selectedItem.track_lots ? "Suivi par lot activé" : "Suivi par lot désactivé"}
                {selectedItem.is_perishable ? " · périssable" : ""}
              </p>
            )}
          </Field>

          <Field label="Entrepôt" required>
            <Select
              {...register("warehouse_id")}
              className={cn("mt-1 w-full", errors.warehouse_id && "border-ruby-300")}
            >
              <option value="">— Choisir —</option>
              {warehousesQuery.data?.data?.map((wh) => (
                <option key={wh.id} value={wh.id}>
                  {wh.name}
                </option>
              ))}
            </Select>
            {errors.warehouse_id && (
              <p className="mt-1 text-xs text-ruby-600">{errors.warehouse_id.message}</p>
            )}
          </Field>
        </div>

        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
          <Field label="Coût unitaire">
            <Input
              type="number"
              step="0.0001"
              {...register("unit_cost", { valueAsNumber: true })}
              className="mt-1 w-full"
              placeholder="0"
            />
            <p className="mt-1 text-xs text-ink-500">
              Utilisé pour la valorisation au coût moyen pondéré.
            </p>
          </Field>

          {(selectedItem?.track_lots || selectedItem?.is_perishable) && (
            <LotSelector
              selectedItemId={selectedItemId}
              itemTrackLots={!!selectedItem?.track_lots}
              absQuantity={absQuantity}
              value={lotField.value}
              onChange={lotField.onChange}
            />
          )}
        </div>

        {selectedItem?.is_perishable && (
          <Field label="Date de péremption">
            <Input
              type="date"
              {...register("expiry_date")}
              className="mt-1 w-full"
            />
          </Field>
        )}

        <Field label="Motif">
          <Textarea
            {...register("reason")}
            maxLength={500}
            className="mt-1 w-full"
            placeholder="Raison du mouvement"
            rows={3}
          />
        </Field>

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            disabled={isSubmitting || !isValid}
            isLoading={isSubmitting}
          >
            {isSubmitting ? "Enregistrement…" : "Enregistrer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

interface ItemPickerProps {
  value: string;
  onChange: (v: string) => void;
  /** Live server-side search query — the wrapper state backs this. */
  search: string;
  /** When the user types in the combobox, the parent's debounced
   * search fires a refetch. */
  onSearchChange: (v: string) => void;
  options: Array<{ value: string; label: string }>;
  loading: boolean;
  error?: string;
}

function ItemPicker({
  value,
  onChange,
  search,
  onSearchChange,
  options,
  loading,
  error,
}: ItemPickerProps) {
  // The Combobox does its own client-side filter for instant feedback.
  // The parent's `onSearchChange` is what triggers the debounced
  // server-side fetch; we forward the combobox's internal query so the
  // API gets the same needle.
  return (
    <div className="space-y-1">
      <SearchableItemCombobox
        value={value}
        onChange={onChange}
        options={options}
        onSearchChange={onSearchChange}
        loading={loading}
        error={error}
        externalQuery={search}
        search={search}
      />
    </div>
  );
}

/**
 * Combobox that mirrors its internal query back to the parent so the
 * parent can debounce and re-fetch from the server.
 */
function SearchableItemCombobox({
  value,
  onChange,
  search,
  onSearchChange,
  options,
  loading,
  error,
  externalQuery,
}: ItemPickerProps & { externalQuery: string }) {
  return (
    <div className="space-y-1">
      <ItemComboboxInput
        value={value}
        onChange={onChange}
        options={options}
        error={error}
        onInputChange={onSearchChange}
        externalQuery={externalQuery}
      />
      {loading && (
        <p className="text-xs text-ink-500">Chargement…</p>
      )}
    </div>
  );
}

/**
 * Controlled Combobox whose `value` reflects the chosen item and whose
 * `onInputChange` mirrors the visible input text. We can't reuse the
 * raw `Combobox` here because that component controls its own input
 * value (the typed query). We need to drive the server-side fetch
 * from that query.
 */
function ItemComboboxInput({
  value,
  onChange,
  options,
  error,
  onInputChange,
  externalQuery,
}: {
  value: string;
  onChange: (v: string) => void;
  options: Array<{ value: string; label: string }>;
  error?: string;
  onInputChange: (q: string) => void;
  externalQuery: string;
}) {
  const [open, setOpen] = React.useState(false);
  const [query, setQuery] = React.useState("");
  const [highlighted, setHighlighted] = React.useState(0);

  // Sync the combobox's filter query with the parent's debounced
  // server search. After a fetch, the parent passes the same query
  // back; we restore the visible text so the user sees their query.
  React.useEffect(() => {
    setQuery(externalQuery);
  }, [externalQuery]);

  const selected = options.find((o) => o.value === value);
  const filtered = React.useMemo(() => {
    const needle = query.trim().toLowerCase();
    if (needle === "") return options;
    return options.filter((o) => o.label.toLowerCase().includes(needle));
  }, [options, query]);

  function commit(v: string) {
    onChange(v);
    setOpen(false);
    setQuery("");
    onInputChange("");
  }

  function onKeyDown(e: React.KeyboardEvent<HTMLInputElement>) {
    if (e.key === "Escape") { setOpen(false); setQuery(""); onInputChange(""); return; }
    if (e.key === "ArrowDown") {
      e.preventDefault();
      setOpen(true);
      setHighlighted((h) => Math.min(h + 1, filtered.length - 1));
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      setHighlighted((h) => Math.max(h - 1, 0));
    } else if (e.key === "Enter") {
      e.preventDefault();
      const opt = filtered[highlighted];
      if (opt) commit(opt.value);
    }
  }

  return (
    <div className="relative w-full">
      <input
        type="text"
        role="combobox"
        aria-expanded={open}
        aria-controls="item-combobox-listbox"
        autoComplete="off"
        value={open ? query : selected?.label ?? ""}
        placeholder={selected ? undefined : "Rechercher par nom ou SKU…"}
        onFocus={() => { setOpen(true); setQuery(""); onInputChange(""); }}
        onChange={(e) => { setQuery(e.target.value); if (!open) setOpen(true); onInputChange(e.target.value); }}
        onKeyDown={onKeyDown}
        className={cn(
          "w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm",
          "focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20",
          error && "border-ruby-300",
        )}
      />
      {open && filtered.length > 0 && (
        <ul
          id="item-combobox-listbox"
          role="listbox"
          className="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-md border border-ink-200 bg-canvas py-1 shadow-elevated"
        >
          {filtered.map((opt, idx) => (
            <li
              key={opt.value}
              role="option"
              aria-selected={opt.value === value}
              onMouseDown={(e) => { e.preventDefault(); commit(opt.value); }}
              onMouseEnter={() => setHighlighted(idx)}
              className={cn(
                "flex cursor-pointer items-center justify-between px-3 py-1.5 text-sm",
                idx === highlighted && "bg-canvas-subtle",
              )}
            >
              <span className="truncate">{opt.label}</span>
            </li>
          ))}
        </ul>
      )}
      {open && filtered.length === 0 && (
        <p className="absolute z-50 mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-xs text-ink-500 shadow-elevated">
          Aucun résultat pour « {query} ».
        </p>
      )}
      {error && <p className="mt-1 text-xs text-ruby-600">{error}</p>}
    </div>
  );
}

interface LotSelectorProps {
  selectedItemId: string;
  itemTrackLots: boolean;
  absQuantity: boolean;
  value: string | null | undefined;
  onChange: (v: string) => void;
}

/**
 * Per-lot selector — surfaces the article's existing lots (FEFO
 * sorted by expiry date) and lets the operator:
 *  - pick an existing lot (default = the one with the earliest expiry,
 *    unless they have explicitly chosen another);
 *  - or type a brand new lot reference (server-side generates one
 *    when the article is lot-tracked and none is provided — but the
 *    operator can also force a specific code).
 */
function LotSelector({
  selectedItemId,
  itemTrackLots,
  absQuantity,
  value,
  onChange,
}: LotSelectorProps) {
  const { data } = useStockItemLots(selectedItemId);
  const lots = (data?.data ?? [])
    .filter((l) => Number(l.quantity) > 0)
    .sort((a, b) => {
      // FEFO: null expiry last (FIFO if no expiry); earlier first.
      if (a.expiry_date && b.expiry_date) {
        return a.expiry_date.localeCompare(b.expiry_date);
      }
      if (a.expiry_date) return -1;
      if (b.expiry_date) return 1;
      return a.lot_reference.localeCompare(b.lot_reference);
    });

  React.useEffect(() => {
    if (value || lots.length === 0) return;
    // Auto-pick the earliest-expiring lot for OUTBOUND movements.
    // For INBOUND movements (absQuantity === false), we let the
    // operator type or generate a new reference server-side.
    if (absQuantity && lots[0]) {
      onChange(lots[0].lot_reference);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selectedItemId, absQuantity, lots.length]);

  return (
    <Field label="Référence de lot">
      {lots.length > 0 ? (
        <>
          <select
            value={value ?? ""}
            onChange={(e) => onChange(e.target.value)}
            className="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
          >
            <option value="">— Choisir un lot —</option>
            {lots.map((l) => (
              <option key={l.lot_reference} value={l.lot_reference}>
                {l.lot_reference} ({l.quantity} dispo
                {l.expiry_date ? ` · péremption ${l.expiry_date}` : ""})
              </option>
            ))}
            <option value="__new__">— Nouveau lot (saisie manuelle) —</option>
          </select>
          {value === "__new__" && (
            <Input
              value=""
              onChange={(e) => onChange(e.target.value)}
              placeholder="ex: LOT-2026-08-15-A"
              maxLength={64}
              className="mt-2 w-full"
              autoFocus
            />
          )}
        </>
      ) : (
        <Input
          value={value ?? ""}
          onChange={(e) => onChange(e.target.value)}
          placeholder={itemTrackLots ? "Auto-généré si vide (LOT-{SKU}-{date})" : "ex: LOT-2026-08-15"}
          maxLength={64}
          className="mt-1 w-full"
        />
      )}
      <p className="mt-1 text-xs text-ink-500">
        {itemTrackLots
          ? "Article suivi par lot — la traçabilité est obligatoire."
          : "Lot optionnel pour cet article."}
        {absQuantity && lots[0] && " FEFO : le plus proche de la péremption est sélectionné."}
      </p>
    </Field>
  );
}