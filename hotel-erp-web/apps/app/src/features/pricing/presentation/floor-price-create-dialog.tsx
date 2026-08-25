"use client";

/**
 * Chantier 28, Lot 4 — M8-5/D-077. Un plancher par catégorie, valable
 * toute l'année (plage non choisie) ou restreint à une plage
 * tarifaire précise.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useQuery } from "@tanstack/react-query";
import { Button, Field, Input, Select, Modal, ModalBody, ModalFooter } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useRatePeriodList } from "./use-pricing";
import type { RoomCategory } from "@hotel-erp/domain-types";
import type { CreateFloorPriceInput } from "@hotel-erp/domain-types";

const schema = z.object({
  room_category_id: z.string().min(1, "Catégorie requise"),
  rate_period_id: z.string().optional().or(z.literal("")),
  floor_price: z.string().min(1, "Montant requis"),
  currency: z.string().length(3),
});

type FormValues = z.infer<typeof schema>;

export interface FloorPriceCreateDialogProps {
  open: boolean;
  onClose: () => void;
  onSubmit: (payload: CreateFloorPriceInput) => Promise<void>;
  submitting: boolean;
  defaultCurrency: string;
}

export function FloorPriceCreateDialog({ open, onClose, onSubmit, submitting, defaultCurrency }: FloorPriceCreateDialogProps) {
  const { session } = useSessionContext();
  const categoriesQuery = useQuery<RoomCategory[]>({
    queryKey: ["room-categories", "list", "active"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.roomCategories.list({ status: "active" });
      return res.data;
    },
    enabled: !!session && open,
  });
  const periodsQuery = useRatePeriodList();

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: { room_category_id: "", rate_period_id: "", floor_price: "", currency: defaultCurrency },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset({ room_category_id: "", rate_period_id: "", floor_price: "", currency: defaultCurrency });
  }, [open, defaultCurrency, reset]);

  const submit = handleSubmit(async (values) => {
    await onSubmit({
      room_category_id: values.room_category_id,
      rate_period_id: values.rate_period_id || null,
      floor_price: values.floor_price,
      currency: values.currency.toUpperCase(),
    });
  });

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Nouveau prix plancher"
      description="Aucun tarif — de base, ajusté par une plage, ou réduit par une règle de rendement ou une promotion — ne descend jamais sous ce seuil."
    >
      <form onSubmit={submit}>
        <ModalBody className="space-y-4 px-6 py-4">
          <Field label="Catégorie de chambre" required htmlFor="fp-category" error={errors.room_category_id?.message}>
            <Select id="fp-category" {...register("room_category_id")}>
              <option value="">— Choisir —</option>
              {(categoriesQuery.data ?? []).map((c) => (
                <option key={c.id} value={c.id}>{c.name}</option>
              ))}
            </Select>
          </Field>

          <Field
            label="Plage tarifaire"
            optional
            htmlFor="fp-period"
            hint="Sans sélection, le plancher vaut toute l'année pour cette catégorie."
          >
            <Select id="fp-period" {...register("rate_period_id")}>
              <option value="">— Toute l'année —</option>
              {(periodsQuery.data?.data ?? []).map((p) => (
                <option key={p.id} value={p.id}>{p.name}</option>
              ))}
            </Select>
          </Field>

          <div className="grid grid-cols-2 gap-3">
            <Field label="Prix plancher / nuit" required htmlFor="fp-amount" error={errors.floor_price?.message}>
              <Input id="fp-amount" inputMode="decimal" {...register("floor_price")} placeholder="35000" />
            </Field>
            <Field label="Devise" required htmlFor="fp-currency">
              <Input id="fp-currency" {...register("currency")} className="uppercase" maxLength={3} />
            </Field>
          </div>
        </ModalBody>
        <ModalFooter className="flex justify-end gap-2 border-t border-ink-100 px-6 py-4">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="gold" isLoading={submitting}>Enregistrer</Button>
        </ModalFooter>
      </form>
    </Modal>
  );
}
