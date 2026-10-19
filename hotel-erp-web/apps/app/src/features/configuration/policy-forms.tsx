"use client";

import * as React from "react";
import { Field, Input, Select, Textarea } from "@/presentation/primitives";
import type { Policy } from "@hotel-erp/domain-types";

/**
 * D-096 — Formulaires par type de politique M6.
 *
 * Avant : un seul `PolicySheet` rendait 4 champs génériques (code,
 * nom, description, active) + un textarea JSON pour les champs
 * spécifiques. L'opérateur devait écrire du JSON à la main — un
 * non-développeur n'avait aucune chance.
 *
 * Après : chaque type de politique a son propre composant qui rend
 * les champs typés (Input number, Select, Switch). Le backend
 * reçoit toujours le même payload `extras` (clé/valeur), mais le
 * front le construit à partir de champs structurés.
 *
 * Convention : chaque composant exporte `default` et reçoit
 * `extras: Record<string, unknown>` + `onChange: (next) => void`.
 */

type Extras = Record<string, unknown>;
type ExtrasChange = (next: Extras) => void;

/* ---------------------------------------------------------------- *
 *  Politique d'annulation
 * ---------------------------------------------------------------- */
export function CancellationFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-2 gap-4">
      <Field
        label="Délai d'annulation gratuite (heures)"
        required
        error={
          typeof extras.free_cancellation_hours === "number" &&
          extras.free_cancellation_hours < 0
            ? "Doit être positif"
            : undefined
        }
      >
        <Input
          type="number"
          min={0}
          value={(extras.free_cancellation_hours as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              free_cancellation_hours: Number(e.target.value) || 0,
            })
          }
          placeholder="48"
        />
      </Field>
      <Field
        label="Type de pénalité"
        required
      >
        <Select
          value={(extras.penalty_type as string) ?? "percent"}
          onChange={(e) => onChange({ ...extras, penalty_type: e.target.value })}
        >
          <option value="none">Aucune</option>
          <option value="percent">Pourcentage du séjour</option>
          <option value="fixed">Montant fixe</option>
          <option value="nights">Nuits de séjour</option>
        </Select>
      </Field>
      <Field
        label="Valeur de la pénalité"
        tooltip="Si le type est Pourcentage, saisir 0-100. Si Montant fixe, saisir dans la devise de l'établissement. Si Nuits, saisir le nombre de nuits."
      >
        <Input
          type="number"
          min={0}
          value={(extras.penalty_value as number) ?? ""}
          onChange={(e) =>
            onChange({ ...extras, penalty_value: Number(e.target.value) || 0 })
          }
          placeholder="50"
        />
      </Field>
      <Field label="Remboursable">
        <Select
          value={
            extras.is_refundable === false ? "0" : "1"
          }
          onChange={(e) =>
            onChange({ ...extras, is_refundable: e.target.value === "1" })
          }
        >
          <option value="1">Oui — le client est remboursé (avec pénalité éventuelle)</option>
          <option value="0">Non — la pénalité est conservée par l'hôtel</option>
        </Select>
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Garantie
 * ---------------------------------------------------------------- */
export function GuaranteeFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-2 gap-4">
      <Field label="Type de garantie" required>
        <Select
          value={(extras.guarantee_type as string) ?? "none"}
          onChange={(e) =>
            onChange({ ...extras, guarantee_type: e.target.value })
          }
        >
          <option value="none">Aucune garantie</option>
          <option value="deposit_percent">Acompte en % du séjour</option>
          <option value="deposit_fixed">Acompte fixe</option>
          <option value="card_imprint">Empreinte carte (legacy)</option>
        </Select>
      </Field>
      <Field
        label="Montant de l'acompte"
        tooltip="Pourcentage (0-100) ou montant fixe selon le type choisi. Saisi dans la devise de l'établissement."
      >
        <Input
          type="number"
          min={0}
          value={(extras.amount_value as number) ?? ""}
          onChange={(e) =>
            onChange({ ...extras, amount_value: Number(e.target.value) || 0 })
          }
          placeholder="30"
        />
      </Field>
      <Field
        label="Délai de prise (heures après réservation)"
        tooltip="Si la garantie n'est pas prise dans ce délai, l'hôtel peut annuler la réservation automatiquement."
      >
        <Input
          type="number"
          min={0}
          value={(extras.take_guarantee_after_hours as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              take_guarantee_after_hours: Number(e.target.value) || 0,
            })
          }
          placeholder="24"
        />
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  No-show
 * ---------------------------------------------------------------- */
export function NoShowFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-2 gap-4">
      <Field
        label="Délai avant requalification (heures)"
        tooltip="Après l'heure d'arrivée prévue, si le client ne s'est pas présenté, la réservation passe en no-show après ce délai."
      >
        <Input
          type="number"
          min={0}
          value={(extras.qualification_delay_hours as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              qualification_delay_hours: Number(e.target.value) || 0,
            })
          }
          placeholder="2"
        />
      </Field>
      <Field label="Type de pénalité">
        <Select
          value={(extras.penalty_type as string) ?? "first_night"}
          onChange={(e) =>
            onChange({ ...extras, penalty_type: e.target.value })
          }
        >
          <option value="none">Aucune</option>
          <option value="percent">Pourcentage du séjour</option>
          <option value="fixed">Montant fixe</option>
          <option value="first_night">Première nuit</option>
        </Select>
      </Field>
      <Field
        label="Valeur de la pénalité"
        tooltip="Si Pourcentage, saisir 0-100. Si Montant fixe, saisir dans la devise."
      >
        <Input
          type="number"
          min={0}
          value={(extras.penalty_value as number) ?? ""}
          onChange={(e) =>
            onChange({ ...extras, penalty_value: Number(e.target.value) || 0 })
          }
        />
      </Field>
      <Field
        label="Remise en vente automatique"
        tooltip="Si Oui, la chambre est automatiquement remise en vente dès la qualification no-show."
      >
        <Select
          value={extras.release_room_for_resale === false ? "0" : "1"}
          onChange={(e) =>
            onChange({
              ...extras,
              release_room_for_resale: e.target.value === "1",
            })
          }
        >
          <option value="1">Oui</option>
          <option value="0">Non — la chambre reste bloquée</option>
        </Select>
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Modification de réservation
 * ---------------------------------------------------------------- */
export function ModificationFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="space-y-4">
      <div className="grid grid-cols-3 gap-4">
        <Field label="Modification de date">
          <Select
            value={
              extras.allow_date_change === false ? "0" : "1"
            }
            onChange={(e) =>
              onChange({
                ...extras,
                allow_date_change: e.target.value === "1",
              })
            }
          >
            <option value="1">Autorisée</option>
            <option value="0">Interdite</option>
          </Select>
        </Field>
        <Field label="Changement de chambre">
          <Select
            value={
              extras.allow_room_change === false ? "0" : "1"
            }
            onChange={(e) =>
              onChange({
                ...extras,
                allow_room_change: e.target.value === "1",
              })
            }
          >
            <option value="1">Autorisé</option>
            <option value="0">Interdit</option>
          </Select>
        </Field>
        <Field label="Changement de catégorie">
          <Select
            value={
              extras.allow_category_change === false ? "0" : "1"
            }
            onChange={(e) =>
              onChange({
                ...extras,
                allow_category_change: e.target.value === "1",
              })
            }
          >
            <option value="1">Autorisé</option>
            <option value="0">Interdit</option>
          </Select>
        </Field>
      </div>
      <div className="grid grid-cols-2 gap-4">
        <Field
          label="Frais de modification activés"
          tooltip="Si Oui, des frais sont appliqués au client à chaque modification réussie (cf. champ « Montant »). Si Non, les modifications sont gratuites."
        >
          <Select
            value={
              extras.fee_on_modification === false ? "0" : "1"
            }
            onChange={(e) =>
              onChange({
                ...extras,
                fee_on_modification: e.target.value === "1",
              })
            }
          >
            <option value="1">Oui — facturer chaque modification</option>
            <option value="0">Non — modification gratuite</option>
          </Select>
        </Field>
        <Field
          label="Montant des frais de modification"
          tooltip="Coût appliqué au client à chaque modification réussie, dans la devise de l'établissement. Mettre 0 pour une modification gratuite (ne s'applique que si « Frais activés » est sur Oui)."
        >
          <Input
            type="number"
            min={0}
            value={(extras.modification_fee as number) ?? ""}
            onChange={(e) =>
              onChange({
                ...extras,
                modification_fee: Number(e.target.value) || 0,
              })
            }
            placeholder="0"
          />
        </Field>
        <Field
          label="Délai minimum avant check-in (heures)"
          tooltip="Au-delà de ce délai avant l'arrivée, aucune modification n'est acceptée. Au-dessous, les modifications sont possibles tant que les 3 toggles ci-dessus le permettent."
        >
          <Input
            type="number"
            min={0}
            value={(extras.min_hours_before_checkin as number) ?? ""}
            onChange={(e) =>
              onChange({
                ...extras,
                min_hours_before_checkin: Number(e.target.value) || 0,
              })
            }
            placeholder="24"
          />
        </Field>
      </div>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Enfants et lits supplémentaires
 * ---------------------------------------------------------------- */
export function ChildrenFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-2 gap-4">
      <Field
        label="Âge de gratuité"
        tooltip="En dessous de cet âge, l'enfant dort gratuitement dans la chambre des parents."
      >
        <Input
          type="number"
          min={0}
          max={18}
          value={(extras.free_age_threshold as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              free_age_threshold: Number(e.target.value) || 0,
            })
          }
          placeholder="5"
        />
      </Field>
      <Field
        label="Âge maximum enfant"
        tooltip="Au-delà de cet âge, l'enfant est facturé comme un adulte."
      >
        <Input
          type="number"
          min={0}
          max={18}
          value={(extras.child_age_max as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              child_age_max: Number(e.target.value) || 0,
            })
          }
          placeholder="12"
        />
      </Field>
      <Field
        label="Tarif enfant (% du tarif adulte)"
        tooltip="Pourcentage du tarif adulte facturé pour un enfant entre l'âge de gratuité et l'âge maximum. 50 = moitié prix."
      >
        <Input
          type="number"
          min={0}
          max={100}
          value={(extras.child_rate_percent as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              child_rate_percent: Number(e.target.value) || 0,
            })
          }
          placeholder="50"
        />
      </Field>
      <Field
        label="Lits d'appoint max par chambre"
        tooltip="Au-delà, l'enfant supplémentaire n'est pas acceptée dans la chambre."
      >
        <Input
          type="number"
          min={0}
          max={3}
          value={(extras.max_extra_beds_per_room as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              max_extra_beds_per_room: Number(e.target.value) || 0,
            })
          }
          placeholder="1"
        />
      </Field>
      <Field
        label="Coût du lit d'appoint (par nuit)"
        tooltip="Montant facturé par nuit pour un lit d'appoint ajouté à la chambre, dans la devise de l'établissement."
      >
        <Input
          type="number"
          min={0}
          value={(extras.extra_bed_cost as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              extra_bed_cost: Number(e.target.value) || 0,
            })
          }
          placeholder="10000"
        />
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Early check-in / late check-out
 * ---------------------------------------------------------------- */
export function EarlyLateFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-2 gap-4">
      <Field
        label="Heure standard de check-in"
        tooltip="Heure à laquelle le client peut normalement arriver sans frais."
      >
        <Input
          type="time"
          value={(extras.standard_checkin_time as string) ?? "15:00"}
          onChange={(e) =>
            onChange({ ...extras, standard_checkin_time: e.target.value })
          }
        />
      </Field>
      <Field
        label="Heure standard de check-out"
        tooltip="Heure à laquelle le client doit normalement partir sans frais."
      >
        <Input
          type="time"
          value={(extras.standard_checkout_time as string) ?? "11:00"}
          onChange={(e) =>
            onChange({ ...extras, standard_checkout_time: e.target.value })
          }
        />
      </Field>
      <Field
        label="Tolérance early check-in (heures)"
        tooltip="Nombre d'heures avant l'heure standard pendant lesquelles l'arrivée est gratuite."
      >
        <Input
          type="number"
          min={0}
          value={(extras.early_checkin_grace_hours as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              early_checkin_grace_hours: Number(e.target.value) || 0,
            })
          }
          placeholder="3"
        />
      </Field>
      <Field
        label="Frais early check-in (par heure)"
        tooltip="Frais par heure d'arrivée anticipée au-delà de la tolérance, dans la devise de l'établissement."
      >
        <Input
          type="number"
          min={0}
          value={(extras.early_checkin_fee as number) ?? ""}
          onChange={(e) =>
            onChange({ ...extras, early_checkin_fee: Number(e.target.value) || 0 })
          }
          placeholder="5000"
        />
      </Field>
      <Field
        label="Tolérance late check-out (heures)"
        tooltip="Nombre d'heures après l'heure standard pendant lesquelles le départ est gratuit."
      >
        <Input
          type="number"
          min={0}
          value={(extras.late_checkout_grace_hours as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              late_checkout_grace_hours: Number(e.target.value) || 0,
            })
          }
          placeholder="2"
        />
      </Field>
      <Field
        label="Frais late check-out (par heure)"
        tooltip="Frais par heure de départ tardif au-delà de la tolérance, dans la devise de l'établissement."
      >
        <Input
          type="number"
          min={0}
          value={(extras.late_checkout_fee_per_hour as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              late_checkout_fee_per_hour: Number(e.target.value) || 0,
            })
          }
          placeholder="5000"
        />
      </Field>
      <Field
        label="Frais late check-out (% du tarif nuit)"
        tooltip="Pourcentage appliqué sur la première nuit (ou la nuit suivante) si le mode par heure est désactivé. Mettre 0 pour ne facturer qu'à l'heure."
      >
        <Input
          type="number"
          min={0}
          max={100}
          value={(extras.late_checkout_fee_percent as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              late_checkout_fee_percent: Number(e.target.value) || 0,
            })
          }
          placeholder="0"
        />
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Overbooking
 * ---------------------------------------------------------------- */
export function OverbookingFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-3 gap-4">
      <Field
        label="Surbooking max (%)"
        tooltip="Pourcentage maximum de chambres vendables au-delà du parc vendable. Ex: 5 = vendre 105 chambres pour 100 dispos."
      >
        <Input
          type="number"
          min={0}
          max={50}
          value={(extras.max_overbooking_percent as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              max_overbooking_percent: Number(e.target.value) || 0,
            })
          }
          placeholder="5"
        />
      </Field>
      <Field
        label="Début de validité"
        tooltip="Si vide, la politique est active en permanence."
      >
        <Input
          type="date"
          value={(extras.effective_from as string) ?? ""}
          onChange={(e) =>
            onChange({ ...extras, effective_from: e.target.value || null })
          }
        />
      </Field>
      <Field label="Fin de validité">
        <Input
          type="date"
          value={(extras.effective_until as string) ?? ""}
          onChange={(e) =>
            onChange({ ...extras, effective_until: e.target.value || null })
          }
        />
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Réservations de groupe
 * ---------------------------------------------------------------- */
export function GroupBookingFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  return (
    <div className="grid grid-cols-2 gap-4">
      <Field
        label="Chambres minimum pour tarif groupe"
        tooltip="À partir de ce nombre de chambres, le tarif groupe (réduction) s'applique automatiquement."
      >
        <Input
          type="number"
          min={2}
          value={(extras.min_rooms_for_group_rate as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              min_rooms_for_group_rate: Number(e.target.value) || 0,
            })
          }
          placeholder="5"
        />
      </Field>
      <Field
        label="Remise groupe (%)"
        tooltip="Pourcentage de remise appliqué automatiquement quand le seuil est atteint. 0 = pas de remise."
      >
        <Input
          type="number"
          min={0}
          max={50}
          value={(extras.group_rate_discount_percent as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              group_rate_discount_percent: Number(e.target.value) || 0,
            })
          }
          placeholder="10"
        />
      </Field>
      <Field
        label="Acompte (% du total)"
        tooltip="Pourcentage du montant total facturé immédiatement à la réservation du groupe. 0 = pas d'acompte."
      >
        <Input
          type="number"
          min={0}
          max={100}
          value={(extras.deposit_required_percent as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              deposit_required_percent: Number(e.target.value) || 0,
            })
          }
          placeholder="30"
        />
      </Field>
      <Field
        label="Délai de paiement (jours)"
        tooltip="Nombre de jours dont dispose le client pour solder le groupe après la dernière nuitée."
      >
        <Input
          type="number"
          min={0}
          value={(extras.payment_terms_days as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              payment_terms_days: Number(e.target.value) || 0,
            })
          }
          placeholder="30"
        />
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Remboursement
 * ---------------------------------------------------------------- */
export function RefundFields({
  extras,
  onChange,
}: {
  extras: Extras;
  onChange: ExtrasChange;
}) {
  const allowedMethods = Array.isArray(extras.allowed_refund_methods)
    ? (extras.allowed_refund_methods as string[])
    : [];

  const toggleMethod = (m: string) => {
    const next = allowedMethods.includes(m)
      ? allowedMethods.filter((x) => x !== m)
      : [...allowedMethods, m];
    onChange({ ...extras, allowed_refund_methods: next });
  };

  return (
    <div className="space-y-4">
      <Field
        label="Délai de traitement (jours)"
        tooltip="Nombre de jours ouvrés entre la demande de remboursement et le virement effectif."
      >
        <Input
          type="number"
          min={0}
          value={(extras.processing_delay_days as number) ?? ""}
          onChange={(e) =>
            onChange({
              ...extras,
              processing_delay_days: Number(e.target.value) || 0,
            })
          }
          placeholder="7"
        />
      </Field>
      <Field label="Méthodes de remboursement acceptées">
        <div className="flex flex-col gap-2">
          {[
            { value: "original_payment_method", label: "Méthode de paiement d'origine" },
            { value: "bank_transfer", label: "Virement bancaire" },
            { value: "cash", label: "Espèces" },
            { value: "mobile_money", label: "Mobile Money" },
            { value: "credit_note", label: "Note de crédit" },
          ].map((m) => (
            <label
              key={m.value}
              className="flex items-center gap-2 text-sm"
            >
              <input
                type="checkbox"
                checked={allowedMethods.includes(m.value)}
                onChange={() => toggleMethod(m.value)}
                className="h-4 w-4 rounded border-ink-300"
              />
              {m.label}
            </label>
          ))}
        </div>
      </Field>
    </div>
  );
}

/* ---------------------------------------------------------------- *
 *  Dispatcher
 * ---------------------------------------------------------------- */
type FieldComponent = React.ComponentType<{
  extras: Extras;
  onChange: ExtrasChange;
}>;

const POLICY_FIELD_BY_TYPE: Record<string, FieldComponent | undefined> = {
  cancellation: CancellationFields,
  guarantee: GuaranteeFields,
  "no-show": NoShowFields,
  modification: ModificationFields,
  children: ChildrenFields,
  "early-late": EarlyLateFields,
  overbooking: OverbookingFields,
  "group-booking": GroupBookingFields,
  "refund": RefundFields,
};

/**
 * Rend les champs structurés pour un type de politique donné. Si le
 * type n'est pas dans la table de dispatch (politique supprimée ou
 * nouvelle), retourne `null` et le caller doit afficher un message
 * d'erreur.
 */
export function PolicyExtrasFields({
  type,
  extras,
  onChange,
}: {
  type: string;
  extras: Extras;
  onChange: ExtrasChange;
}): React.ReactElement | null {
  const Component = POLICY_FIELD_BY_TYPE[type];
  if (!Component) return null;
  return <Component extras={extras} onChange={onChange} />;
}

/* ---------------------------------------------------------------- *
 *  Helpers (utilisés par PolicySheet)
 * ---------------------------------------------------------------- */

/**
 * Helper exporté : convertit un extras saisi en form fields en
 * payload `extras` JSON-compatible. Pour l'instant c'est un
 * passe-plat (les form fields écrivent déjà du JSON-compatible),
 * mais l'API permet une évolution future (validation supplémentaire,
 * transformation d'unités, etc.).
 */
export function buildExtrasForBackend(extras: Extras): Extras {
  return { ...extras };
}
