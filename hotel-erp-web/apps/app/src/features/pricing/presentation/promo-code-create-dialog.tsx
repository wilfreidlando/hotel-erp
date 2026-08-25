"use client";

/**
 * Chantier 28, Lot 4 — M8-14/15. Le bouton « Nouveau code promo »
 * n'ouvrait jusqu'ici rien. Le code promo réduit désormais réellement
 * un devis (ApplyPromoCodeAction, Lot 2) — ce formulaire est le
 * premier point où l'effet devient visible pour un utilisateur.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Button, Field, Input, Select, Modal, ModalBody, ModalFooter } from "@/presentation/primitives";
import type { CreatePromoCodeInput } from "@hotel-erp/domain-types";

const schema = z
  .object({
    code: z.string().min(2, "Code requis").max(64),
    description: z.string().max(255).optional().or(z.literal("")),
    discount_kind: z.enum(["PERCENT", "FIXED_AMOUNT"]),
    discount_value: z.string().min(1, "Valeur requise"),
    currency: z.string().length(3),
    min_nights: z.coerce.number().int().min(0).default(0),
    min_total: z.string().optional().or(z.literal("")),
    valid_from: z.string().min(1, "Date de début requise"),
    valid_until: z.string().min(1, "Date de fin requise"),
    max_total_uses: z.coerce.number().int().min(1).optional().or(z.literal("")),
  })
  .refine((v) => v.valid_until >= v.valid_from, {
    message: "La fin de validité doit être après le début",
    path: ["valid_until"],
  });

type FormValues = z.infer<typeof schema>;

export interface PromoCodeCreateDialogProps {
  open: boolean;
  onClose: () => void;
  onSubmit: (payload: CreatePromoCodeInput) => Promise<void>;
  submitting: boolean;
  defaultCurrency: string;
}

export function PromoCodeCreateDialog({ open, onClose, onSubmit, submitting, defaultCurrency }: PromoCodeCreateDialogProps) {
  const {
    register,
    handleSubmit,
    reset,
    watch,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      code: "",
      description: "",
      discount_kind: "PERCENT",
      discount_value: "",
      currency: defaultCurrency,
      min_nights: 0,
      min_total: "",
      valid_from: new Date().toISOString().slice(0, 10),
      valid_until: "",
      max_total_uses: "",
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset((prev) => ({ ...prev, currency: defaultCurrency }));
  }, [open, defaultCurrency, reset]);

  const discountKind = watch("discount_kind");

  const submit = handleSubmit(async (values) => {
    await onSubmit({
      code: values.code.toUpperCase(),
      description: values.description || null,
      discount_kind: values.discount_kind,
      discount_value: values.discount_value,
      currency: values.currency.toUpperCase(),
      min_nights: values.min_nights,
      min_total: values.min_total || null,
      valid_from: values.valid_from,
      valid_until: values.valid_until,
      max_total_uses: values.max_total_uses === "" ? null : Number(values.max_total_uses),
    });
  });

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Nouveau code promo"
      description="S'applique en direct au sous-total des nuitées d'un devis — jamais sous le prix plancher du séjour."
    >
      <form onSubmit={submit}>
        <ModalBody className="space-y-4 px-6 py-4">
          <Field label="Code" required htmlFor="pc-code" error={errors.code?.message} hint="Saisi par le client ou la réception à la réservation.">
            <Input id="pc-code" {...register("code")} className="uppercase" placeholder="ETE2026" />
          </Field>

          <Field label="Description" optional htmlFor="pc-description">
            <Input id="pc-description" {...register("description")} placeholder="Offre séjour d'été -15 %" />
          </Field>

          <div className="grid grid-cols-2 gap-3">
            <Field label="Type de réduction" required htmlFor="pc-kind">
              <Select id="pc-kind" {...register("discount_kind")}>
                <option value="PERCENT">Pourcentage</option>
                <option value="FIXED_AMOUNT">Montant fixe</option>
              </Select>
            </Field>
            <Field label={discountKind === "PERCENT" ? "Réduction (%)" : "Réduction (montant)"} required htmlFor="pc-value" error={errors.discount_value?.message}>
              <Input id="pc-value" inputMode="decimal" {...register("discount_value")} placeholder={discountKind === "PERCENT" ? "15" : "5000"} />
            </Field>
          </div>

          {discountKind === "FIXED_AMOUNT" && (
            <Field label="Devise" required htmlFor="pc-currency">
              <Input id="pc-currency" {...register("currency")} className="uppercase" maxLength={3} />
            </Field>
          )}

          <div className="grid grid-cols-2 gap-3">
            <Field label="Durée de séjour minimale (nuits)" htmlFor="pc-min-nights">
              <Input id="pc-min-nights" type="number" min={0} {...register("min_nights")} />
            </Field>
            <Field label="Montant minimum du séjour" optional htmlFor="pc-min-total">
              <Input id="pc-min-total" inputMode="decimal" {...register("min_total")} />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <Field label="Valable à partir du" required htmlFor="pc-valid-from" error={errors.valid_from?.message}>
              <Input id="pc-valid-from" type="date" {...register("valid_from")} />
            </Field>
            <Field label="Jusqu'au" required htmlFor="pc-valid-until" error={errors.valid_until?.message}>
              <Input id="pc-valid-until" type="date" {...register("valid_until")} />
            </Field>
          </div>

          <Field label="Nombre d'utilisations maximum" optional htmlFor="pc-max-uses" hint="Vide = illimité.">
            <Input id="pc-max-uses" type="number" min={1} {...register("max_total_uses")} />
          </Field>
        </ModalBody>
        <ModalFooter className="flex justify-end gap-2 border-t border-ink-100 px-6 py-4">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="gold" isLoading={submitting}>Créer</Button>
        </ModalFooter>
      </form>
    </Modal>
  );
}
