"use client";

/**
 * StockMovementDialog — Sprint F5-T1.
 *
 * Modal for recording a stock movement (PURCHASE_RECEIPT,
 * SALE_CONSUMPTION, INVENTORY_ADJUSTMENT, WASTAGE, etc.). Uses
 * `recordStockMovementSchema` with RHF + zodResolver.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  Button,
  Input,
  Select,
  Sheet,
} from "@/presentation/primitives";
import { recordStockMovementSchema } from "../schemas/inventory.schema";
import { cn } from "@hotel-erp/utils";

type FormValues = z.infer<typeof recordStockMovementSchema>;

interface Props {
  open: boolean;
  onClose: () => void;
}

const MOVEMENT_TYPES: Array<{ value: FormValues["type"]; label: string }> = [
  { value: "PURCHASE_RECEIPT", label: "Réception fournisseur" },
  { value: "SALE_CONSUMPTION", label: "Consommation POS" },
  { value: "MINIBAR_CONSUMPTION", label: "Minibar" },
  { value: "MAINTENANCE_CONSUMPTION", label: "Maintenance" },
  { value: "ROOM_SERVICE_CONSUMPTION", label: "Room service" },
  { value: "TRANSFER_OUT", label: "Transfert sortant" },
  { value: "TRANSFER_IN", label: "Transfert entrant" },
  { value: "INVENTORY_ADJUSTMENT", label: "Ajustement inventaire" },
  { value: "WASTAGE", label: "Perte / casse" },
  { value: "RETURN_TO_SUPPLIER", label: "Retour fournisseur" },
  { value: "OPENING_BALANCE", label: "Stock initial" },
];

export function StockMovementDialog({ open, onClose }: Props) {
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(recordStockMovementSchema),
    defaultValues: {
      stock_item_id: "",
      warehouse_id: "",
      type: "INVENTORY_ADJUSTMENT",
      quantity: 0,
      unit_cost: 0,
      reason: undefined,
      lot_reference: null,
      expiry_date: null,
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const onSubmit = handleSubmit(async (values) => {
    console.info("Stock movement submitted (TODO backend call)", values);
    // TODO: useRecordStockMovement(values).mutateAsync(values)
    reset();
    onClose();
  });

  return (
    <Sheet open={open} onClose={onClose} side="right">
      <form onSubmit={onSubmit} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">
            Mouvement de stock
          </h2>
        </header>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Type
            </span>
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
          </label>

          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Quantité
            </span>
            <Input
              type="number"
              step="0.001"
              {...register("quantity", { valueAsNumber: true })}
              className={cn("mt-1 w-full", errors.quantity && "border-ruby-300")}
            />
            {errors.quantity && (
              <p className="mt-1 text-xs text-ruby-600">{errors.quantity.message}</p>
            )}
          </label>
        </div>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Coût unitaire
            </span>
            <Input
              type="number"
              step="0.0001"
              {...register("unit_cost", { valueAsNumber: true })}
              className="mt-1 w-full"
            />
          </label>
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Lot
            </span>
            <Input {...register("lot_reference")} className="mt-1 w-full" />
          </label>
        </div>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Motif
          </span>
          <Input
            {...register("reason")}
            maxLength={500}
            className="mt-1 w-full"
            placeholder="Raison du mouvement"
          />
        </label>

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" disabled={isSubmitting}>
            {isSubmitting ? "Enregistrement..." : "Enregistrer"}
          </Button>
        </div>
      </form>
    </Sheet>
  );
}