"use client";

/**
 * Chantier 28, Lot 4 — M8-10/11 (ADR-0060). Le bouton « Nouvelle
 * règle » n'ouvrait jusqu'ici rien. Une règle créée ici s'applique
 * désormais en direct à chaque devis (ADR-0060, Lot 2) — pas de job
 * nocturne à attendre.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Button, Field, Input, Select, Modal, ModalBody, ModalFooter } from "@/presentation/primitives";
import { YIELD_CONDITION_KIND_LABELS, YIELD_ADJUSTMENT_KIND_LABELS, statusLabel } from "@/presentation/status/status-labels";
import type { CreateYieldRuleInput, YieldConditionKind, YieldAdjustmentKind } from "@hotel-erp/domain-types";

const CONDITION_KINDS: YieldConditionKind[] = [
  "OCCUPANCY_ABOVE",
  "OCCUPANCY_BELOW",
  "DAYS_BEFORE_ARRIVAL_BELOW",
  "DAYS_BEFORE_ARRIVAL_ABOVE",
  "LOS_ABOVE",
];

const ADJUSTMENT_KINDS: YieldAdjustmentKind[] = [
  "PERCENT_INCREASE",
  "PERCENT_DECREASE",
  "AMOUNT_INCREASE",
  "AMOUNT_DECREASE",
];

const CONDITION_HINTS: Record<YieldConditionKind, string> = {
  OCCUPANCY_ABOVE: "Occupation prévisionnelle de l'établissement, en %.",
  OCCUPANCY_BELOW: "Occupation prévisionnelle de l'établissement, en %.",
  DAYS_BEFORE_ARRIVAL_BELOW: "Nombre de jours avant la nuit concernée.",
  DAYS_BEFORE_ARRIVAL_ABOVE: "Nombre de jours avant la nuit concernée.",
  LOS_ABOVE: "Nombre de nuits du séjour.",
};

const schema = z.object({
  name: z.string().min(2, "Nom requis").max(128),
  condition_kind: z.enum(["OCCUPANCY_ABOVE", "OCCUPANCY_BELOW", "DAYS_BEFORE_ARRIVAL_BELOW", "DAYS_BEFORE_ARRIVAL_ABOVE", "LOS_ABOVE"]),
  condition_threshold: z.string().min(1, "Seuil requis"),
  adjustment_kind: z.enum(["PERCENT_INCREASE", "PERCENT_DECREASE", "AMOUNT_INCREASE", "AMOUNT_DECREASE"]),
  adjustment_value: z.string().min(1, "Valeur requise"),
  priority: z.coerce.number().int().min(0).max(1000).default(100),
});

type FormValues = z.infer<typeof schema>;

export interface YieldRuleCreateDialogProps {
  open: boolean;
  onClose: () => void;
  onSubmit: (payload: CreateYieldRuleInput) => Promise<void>;
  submitting: boolean;
}

export function YieldRuleCreateDialog({ open, onClose, onSubmit, submitting }: YieldRuleCreateDialogProps) {
  const {
    register,
    handleSubmit,
    reset,
    watch,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      name: "",
      condition_kind: "OCCUPANCY_ABOVE",
      condition_threshold: "",
      adjustment_kind: "PERCENT_INCREASE",
      adjustment_value: "",
      priority: 100,
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const conditionKind = watch("condition_kind");

  const submit = handleSubmit(async (values) => {
    await onSubmit({
      name: values.name,
      condition_kind: values.condition_kind,
      condition_threshold: values.condition_threshold,
      adjustment_kind: values.adjustment_kind,
      adjustment_value: values.adjustment_value,
      priority: values.priority,
      is_active: true,
    });
  });

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Nouvelle règle de rendement"
      description="Évaluée à chaque devis, dans l'ordre de priorité — la plus prioritaire d'abord. S'applique après la plage tarifaire, avant le prix plancher."
    >
      <form onSubmit={submit}>
        <ModalBody className="space-y-4 px-6 py-4">
          <Field label="Nom" required htmlFor="yr-name" error={errors.name?.message}>
            <Input id="yr-name" {...register("name")} placeholder="Hausse forte occupation" />
          </Field>

          <div className="grid grid-cols-2 gap-3">
            <Field label="Condition" required htmlFor="yr-condition">
              <Select id="yr-condition" {...register("condition_kind")}>
                {CONDITION_KINDS.map((k) => (
                  <option key={k} value={k}>{statusLabel(YIELD_CONDITION_KIND_LABELS, k)}</option>
                ))}
              </Select>
            </Field>
            <Field label="Seuil" required htmlFor="yr-threshold" error={errors.condition_threshold?.message} hint={CONDITION_HINTS[conditionKind]}>
              <Input id="yr-threshold" inputMode="decimal" {...register("condition_threshold")} placeholder="80" />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <Field label="Ajustement" required htmlFor="yr-adjustment">
              <Select id="yr-adjustment" {...register("adjustment_kind")}>
                {ADJUSTMENT_KINDS.map((k) => (
                  <option key={k} value={k}>{statusLabel(YIELD_ADJUSTMENT_KIND_LABELS, k)}</option>
                ))}
              </Select>
            </Field>
            <Field label="Valeur" required htmlFor="yr-value" error={errors.adjustment_value?.message}>
              <Input id="yr-value" inputMode="decimal" {...register("adjustment_value")} placeholder="10" />
            </Field>
          </div>

          <Field label="Priorité" htmlFor="yr-priority" hint="Plus petit = évalué en premier quand plusieurs règles s'appliquent.">
            <Input id="yr-priority" type="number" min={0} max={1000} {...register("priority")} />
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
