"use client";

/**
 * Chantier 28, Lot 4 — le bouton « Nouveau plan tarifaire » n'ouvrait
 * jusqu'ici aucun formulaire (aucun `onClick`). Contrat aligné sur
 * `CreateRatePlanRequest`/`CreateRatePlanInput` réels — un tarif naît
 * toujours en brouillon (M8-20) : la publication est un geste séparé,
 * volontairement absent de ce formulaire.
 */

import * as React from "react";
import { useForm, Controller } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useQuery } from "@tanstack/react-query";
import { Button, Field, Input, Select, Modal, ModalBody, ModalFooter } from "@/presentation/primitives";
import { Tooltip } from "@/presentation/primitives/tooltip";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { usePolicies } from "@/features/configuration/hooks";
import type { RoomCategory } from "@hotel-erp/domain-types";
import type { CreateRatePlanInput } from "@hotel-erp/domain-types";

const RATE_PLAN_TYPES: Array<{ value: string; label: string }> = [
  { value: "PUBLIC", label: "Public (tarif affiché)" },
  { value: "BAR", label: "BAR (meilleur tarif disponible)" },
  { value: "NEGOTIATED", label: "Négocié (agent)" },
  { value: "CORPORATE", label: "Entreprise" },
  { value: "WEEKLY", label: "Hebdomadaire (7 nuits et plus)" },
  { value: "MONTHLY", label: "Mensuel (28 nuits et plus)" },
];

const schema = z
  .object({
    code: z.string().min(2, "Code requis").max(40),
    name: z.string().min(2, "Nom requis").max(120),
    type: z.string().min(1),
    base_rate: z.string().min(1, "Tarif requis"),
    currency: z.string().length(3),
    valid_from: z.string().min(1, "Date de début requise"),
    valid_to: z.string().optional().or(z.literal("")),
    min_stay: z.coerce.number().int().min(1).default(1),
    max_stay: z.coerce.number().int().min(1).default(30),
    room_category_ids: z.array(z.string()).min(1, "Choisissez au moins une catégorie"),
    description: z.string().max(255).optional().or(z.literal("")),
    is_public: z.boolean().default(true),
    is_sellable_on_ota: z.boolean().default(true),
    includes_breakfast: z.boolean().default(false),
    cancellation_policy_id: z.string().optional().or(z.literal("")),
    guarantee_policy_id: z.string().optional().or(z.literal("")),
  })
  .refine((v) => !v.valid_to || v.valid_to >= v.valid_from, {
    message: "La fin de validité doit être après le début",
    path: ["valid_to"],
  });

type FormValues = z.infer<typeof schema>;

export interface RatePlanCreateDialogProps {
  open: boolean;
  onClose: () => void;
  onSubmit: (payload: CreateRatePlanInput) => Promise<void>;
  submitting: boolean;
  defaultCurrency: string;
}

export function RatePlanCreateDialog({ open, onClose, onSubmit, submitting, defaultCurrency }: RatePlanCreateDialogProps) {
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
  const cancellationPolicies = usePolicies("cancellation");
  const guaranteePolicies = usePolicies("guarantee");

  const {
    register,
    handleSubmit,
    control,
    reset,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      code: "",
      name: "",
      type: "PUBLIC",
      base_rate: "",
      currency: defaultCurrency,
      valid_from: new Date().toISOString().slice(0, 10),
      valid_to: "",
      min_stay: 1,
      max_stay: 30,
      room_category_ids: [],
      description: "",
      is_public: true,
      is_sellable_on_ota: true,
      includes_breakfast: false,
      cancellation_policy_id: "",
      guarantee_policy_id: "",
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset((prev) => ({ ...prev, currency: defaultCurrency }));
  }, [open, defaultCurrency, reset]);

  const submit = handleSubmit(async (values) => {
    await onSubmit({
      code: values.code.toUpperCase(),
      name: values.name,
      type: values.type as CreateRatePlanInput["type"],
      base_rate: values.base_rate,
      currency: values.currency.toUpperCase(),
      valid_from: values.valid_from,
      valid_to: values.valid_to || null,
      min_stay: values.min_stay,
      max_stay: values.max_stay,
      room_category_ids: values.room_category_ids,
      description: values.description || null,
      is_public: values.is_public,
      is_sellable_on_ota: values.is_sellable_on_ota,
      includes_breakfast: values.includes_breakfast,
      cancellation_policy_id: values.cancellation_policy_id || null,
      guarantee_policy_id: values.guarantee_policy_id || null,
    });
  });

  return (
    <Modal
      open={open}
      onClose={onClose}
      size="lg"
      title="Nouveau plan tarifaire"
      description="Créé en brouillon — la vente commence après publication, une fois les politiques rattachées."
    >
      <form onSubmit={submit}>
        <ModalBody className="space-y-4 px-6 py-4">
          <div className="grid grid-cols-2 gap-3">
            <Field
              label="Code"
              required
              htmlFor="rp-code"
              error={errors.code?.message}
              tooltip="Identifiant unique du tarif. Exemples : BAR, FLEX_30, NRH_PROMO. Verrouillé après création."
            >
              <Input id="rp-code" {...register("code")} className="uppercase" placeholder="BAR" />
            </Field>
            <Field
              label="Type"
              required
              htmlFor="rp-type"
              tooltip="PUBLIC = tarif grand public affiché. BAR = meilleur tarif disponible (back-office, opérateurs). AGENCY = tarif négocié agence. CORPO = tarif entreprise. PROMO = tarif promotionnel temporaire."
            >
              <Select id="rp-type" {...register("type")}>
                {RATE_PLAN_TYPES.map((t) => (
                  <option key={t.value} value={t.value}>{t.label}</option>
                ))}
              </Select>
            </Field>
          </div>

          <Field
            label="Nom"
            required
            htmlFor="rp-name"
            error={errors.name?.message}
            tooltip="Nom complet affiché au client et aux opérateurs (ex. « Tarif meilleure offre disponible »)."
          >
            <Input id="rp-name" {...register("name")} placeholder="Tarif meilleure offre" />
          </Field>

          <Field
            label="Description"
            optional
            htmlFor="rp-description"
            hint="Visible par le client sur le moteur de réservation, une fois publié."
            tooltip="Description interne ou publique. Affichée dans l'interface opérateur et, si le tarif est publié, dans la page de l'offre côté client."
          >
            <Input id="rp-description" {...register("description")} />
          </Field>

          <div className="grid grid-cols-2 gap-3">
            <Field
              label="Tarif de base / nuit"
              required
              htmlFor="rp-base-rate"
              error={errors.base_rate?.message}
              hint="Multiple de l'incrément d'arrondi de la devise (25 en XAF)."
              tooltip="Prix de base par nuit, dans la devise de l'établissement. Soumis à l'arrondi D-032 (multiple de 25 en XAF, multiple de 0.01 en EUR). Modifié par les saisons (M8) et les règles de yield (ADR-0060)."
            >
              <Input id="rp-base-rate" inputMode="decimal" {...register("base_rate")} placeholder="65000" />
            </Field>
            <Field
              label="Devise"
              required
              htmlFor="rp-currency"
              tooltip="Code ISO 4217 à 3 lettres (XAF, EUR, USD, …). Doit exister dans l'onglet Devises de la configuration. Pour un tarif Cameroun, XAF par défaut."
            >
              <Input id="rp-currency" {...register("currency")} className="uppercase" maxLength={3} />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <Field
              label="Valable à partir du"
              required
              htmlFor="rp-valid-from"
              error={errors.valid_from?.message}
              tooltip="Date d'entrée en vigueur du tarif. Aucune réservation n'est créée avec ce tarif avant cette date."
            >
              <Input id="rp-valid-from" type="date" {...register("valid_from")} />
            </Field>
            <Field
              label="Jusqu'au"
              optional
              htmlFor="rp-valid-to"
              error={errors.valid_to?.message}
              tooltip="Date de fin de validité. Laisser vide pour un tarif sans date d'expiration."
            >
              <Input id="rp-valid-to" type="date" {...register("valid_to")} />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <Field
              label="Durée min. de séjour (nuits)"
              htmlFor="rp-min-stay"
              tooltip="Séjour minimum pour appliquer ce tarif. Une réservation de 1 nuit ne peut pas utiliser un tarif qui exige min_stay=3."
            >
              <Input id="rp-min-stay" type="number" min={1} {...register("min_stay")} />
            </Field>
            <Field
              label="Durée max. de séjour (nuits)"
              htmlFor="rp-max-stay"
              tooltip="Séjour maximum pour appliquer ce tarif. Au-delà, un autre tarif (généralement plus favorable) sera utilisé."
            >
              <Input id="rp-max-stay" type="number" min={1} {...register("max_stay")} />
            </Field>
          </div>

          <Field
            label="Catégories de chambres"
            required
            error={errors.room_category_ids?.message}
            hint="Le tarif ne peut être choisi que pour ces catégories, à la création d'une réservation."
          >
            <Controller
              name="room_category_ids"
              control={control}
              render={({ field }) => (
                <div className="flex flex-wrap gap-2 rounded-md border border-ink-100 p-3">
                  {categoriesQuery.isLoading && <span className="text-xs text-ink-400">Chargement des catégories…</span>}
                  {!categoriesQuery.isLoading && (categoriesQuery.data ?? []).length === 0 && (
                    <span className="text-xs text-ink-400">Aucune catégorie active — créez-en une dans « Catégories ».</span>
                  )}
                  {(categoriesQuery.data ?? []).map((c) => {
                    const checked = field.value.includes(c.id);
                    return (
                      <label
                        key={c.id}
                        className="flex cursor-pointer items-center gap-1.5 rounded-full border border-ink-100 px-3 py-1 text-xs text-ink-700 has-[:checked]:border-gold-400 has-[:checked]:bg-gold-50 has-[:checked]:text-ink-900"
                      >
                        <input
                          type="checkbox"
                          className="h-3 w-3"
                          checked={checked}
                          onChange={() => {
                            field.onChange(
                              checked ? field.value.filter((id) => id !== c.id) : [...field.value, c.id],
                            );
                          }}
                        />
                        {c.name}
                      </label>
                    );
                  })}
                </div>
              )}
            />
          </Field>

          <div className="grid grid-cols-2 gap-3">
            <Field label="Politique d'annulation" optional htmlFor="rp-cancel-policy" hint="Requise pour publier (M8-2).">
              <Select id="rp-cancel-policy" {...register("cancellation_policy_id")}>
                <option value="">— Aucune —</option>
                {(cancellationPolicies.data ?? []).map((p) => (
                  <option key={p.id} value={p.id}>{p.name}</option>
                ))}
              </Select>
            </Field>
            <Field label="Politique de garantie" optional htmlFor="rp-guarantee-policy" hint="Requise pour publier (M8-2).">
              <Select id="rp-guarantee-policy" {...register("guarantee_policy_id")}>
                <option value="">— Aucune —</option>
                {(guaranteePolicies.data ?? []).map((p) => (
                  <option key={p.id} value={p.id}>{p.name}</option>
                ))}
              </Select>
            </Field>
          </div>

          <div className="flex flex-wrap gap-4 rounded-md border border-ink-100 p-3">
            <label className="flex items-center gap-2 text-sm text-ink-700">
              <input type="checkbox" {...register("is_public")} /> Vente directe (établissement)
            </label>
            <label className="flex items-center gap-2 text-sm text-ink-700">
              <input type="checkbox" {...register("is_sellable_on_ota")} /> Vente via OTA
            </label>
            <label className="flex items-center gap-2 text-sm text-ink-700">
              <input type="checkbox" {...register("includes_breakfast")} /> Petit-déjeuner inclus
            </label>
          </div>
        </ModalBody>
        <ModalFooter className="flex justify-end gap-2 border-t border-ink-100 px-6 py-4">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="gold" isLoading={submitting}>Créer en brouillon</Button>
        </ModalFooter>
      </form>
    </Modal>
  );
}
