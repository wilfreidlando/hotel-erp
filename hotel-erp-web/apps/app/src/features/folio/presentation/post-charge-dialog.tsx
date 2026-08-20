"use client";

/**
 * PostChargeDialog — Sprint F5-T5 (state machine mirror).
 *
 * Modal for posting a manual charge (minibar, spa, laundry, etc.) to a
 * folio. Uses RHF + zodResolver against `postChargeSchema` (F5-T1).
 *
 * Only available when the folio status allows it (OPEN) — checked via
 * `availableFolioActions()` state machine mirror.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  Button,
  Input,
  Select,
  Textarea,
  Modal,
  useToast,
} from "@/presentation/primitives";
import { usePostFolioCharge } from "@/features/folio/hooks";
import { postChargeSchema } from "../schemas/folio.schema";
import { cn } from "@hotel-erp/utils";
import type { UUID } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

type FormValues = z.infer<typeof postChargeSchema>;

const CHARGE_SOURCES = [
  { value: "MINIBAR", label: "Minibar" },
  { value: "SPA", label: "Spa & bien-être" },
  { value: "LAUNDRY", label: "Blanchisserie" },
  { value: "PARKING", label: "Parking" },
  { value: "ROOM_SERVICE", label: "Room service" },
  { value: "MANUAL", label: "Manuel / Autre" },
] as const;

interface Props {
  folioId: UUID;
  open: boolean;
  onClose: () => void;
  postedByUserId?: string;
}

export function PostChargeDialog({ folioId, open, onClose, postedByUserId }: Props) {
  const postCharge = usePostFolioCharge(folioId);
  const toast = useToast();

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(postChargeSchema),
    defaultValues: {
      folio_id: folioId,
      description: "",
      quantity: 1,
      unit_price_cents: 0,
      tax_id: null,
      source: "MANUAL",
      source_reference: undefined,
      source_refs: undefined,
      posted_by_user_id: postedByUserId,
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const onSubmit = handleSubmit(async (values) => {
    try {
      await postCharge.mutateAsync(values);
      toast.success("Dépense ajoutée au compte.");
      onClose();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "l'ajout de la dépense"));
    }
  });

  return (
    <Modal open={open} onClose={onClose} size="lg">
      <form onSubmit={onSubmit} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">
            Ajouter une dépense
          </h2>
          <p className="text-xs text-ink-500">
            Consommation du séjour (minibar, spa, blanchisserie, etc.)
            à reporter sur le compte du client.
          </p>
        </header>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Description
          </span>
          <Input
            {...register("description")}
            maxLength={500}
            className={cn("mt-1 w-full", errors.description && "border-ruby-300")}
            placeholder="Ex: Bouteille d'eau minibar, Soin spa 60min..."
          />
          {errors.description && (
            <p className="mt-1 text-xs text-ruby-600">{errors.description.message}</p>
          )}
        </label>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Source
            </span>
            <Select
              {...register("source")}
              className="mt-1 w-full"
            >
              {CHARGE_SOURCES.map((s) => (
                <option key={s.value} value={s.value}>
                  {s.label}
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
              step="1"
              min={1}
              {...register("quantity", { valueAsNumber: true })}
              className="mt-1 w-full"
            />
          </label>
        </div>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Prix unitaire
          </span>
          <Input
            type="number"
            step="1"
            min={0}
            {...register("unit_price_cents", { valueAsNumber: true })}
            className={cn("mt-1 w-full", errors.unit_price_cents && "border-ruby-300")}
            placeholder="Montant unitaire"
          />
          {errors.unit_price_cents && (
            <p className="mt-1 text-xs text-ruby-600">{errors.unit_price_cents.message}</p>
          )}
        </label>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Référence (optionnel)
          </span>
          <Input
            {...register("source_reference")}
            maxLength={255}
            className="mt-1 w-full"
          />
        </label>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Notes (optionnel)
          </span>
          <Textarea {...register("source_refs")} rows={2} className="mt-1 w-full" />
        </label>

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" disabled={isSubmitting}>
            {isSubmitting ? "Enregistrement..." : "Poster la charge"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}