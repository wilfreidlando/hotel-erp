"use client";

/**
 * RatePlanSection — plan tarifaire, optionnel. Sans sélection, la
 * réservation reste un devis non chiffré (DRAFT, montants à 0), un
 * repli déjà supporté par `CreateReservationAction` côté serveur —
 * pas une valeur par défaut inventée ici.
 */

import { Field, Select } from "@/presentation/primitives";
import { useRatePlanList } from "@/features/pricing/presentation/use-pricing";

export interface RatePlanSectionProps {
  ratePlanId: string;
  onChangeRatePlan: (v: string) => void;
}

export function RatePlanSection({ ratePlanId, onChangeRatePlan }: RatePlanSectionProps) {
  const ratePlansQuery = useRatePlanList({ status: "active" });
  const ratePlans = ratePlansQuery.data?.data ?? [];

  return (
    <Field
      label="Plan tarifaire"
      optional
      htmlFor="rate_plan_id"
      hint="Sans sélection, la réservation reste un devis à chiffrer plus tard."
    >
      <Select
        id="rate_plan_id"
        value={ratePlanId}
        onChange={(e) => onChangeRatePlan(e.target.value)}
        disabled={ratePlansQuery.isLoading || ratePlans.length === 0}
      >
        <option value="">— Non chiffrée pour l'instant —</option>
        {ratePlans.map((rp) => (
          <option key={rp.id} value={rp.id}>
            {rp.name}
          </option>
        ))}
      </Select>
    </Field>
  );
}
