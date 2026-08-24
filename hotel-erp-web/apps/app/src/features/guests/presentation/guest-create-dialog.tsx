"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Button, Input, Select, Modal } from "@/presentation/primitives";
import { cn } from "@hotel-erp/utils";
import type { CreateGuestPayload } from "@hotel-erp/api-client/modules/guests";

/**
 * Contrat réel de `POST establishment/guests`
 * (`CreateGuestRequest.php`) : `nationality` est un code ISO 3166-1
 * **alpha-3** (ex. "CMR"), pas alpha-2 — l'ancien dialogue (supprimé,
 * Chantier 27) demandait par erreur un code à 2 lettres pour un champ
 * que le serveur validait à 3.
 */
const createGuestSchema = z.object({
  first_name: z.string().min(1, "Prénom requis").max(64),
  last_name: z.string().min(1, "Nom requis").max(64),
  email: z.string().email("Email invalide").max(128).optional().or(z.literal("")),
  phone: z.string().max(32).optional(),
  nationality: z
    .string()
    .length(3, "Code pays ISO 3166-1 alpha-3, ex. CMR")
    .optional()
    .or(z.literal("")),
  language: z.string().length(2, "Code langue ISO 639-1, ex. fr").optional().or(z.literal("")),
  birth_date: z.string().optional().or(z.literal("")),
  vip_status: z.enum(["", "SILVER", "GOLD", "PLATINUM"]).optional(),
  marketing_consent: z.boolean().default(false),
  data_processing_consent: z.boolean().default(true),
});

type FormValues = z.infer<typeof createGuestSchema>;

export interface GuestCreateDialogProps {
  open: boolean;
  onClose: () => void;
  onSubmit: (payload: CreateGuestPayload) => Promise<void>;
  submitting: boolean;
}

export function GuestCreateDialog({ open, onClose, onSubmit, submitting }: GuestCreateDialogProps) {
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(createGuestSchema),
    defaultValues: {
      first_name: "",
      last_name: "",
      email: "",
      phone: "",
      nationality: "",
      language: "",
      birth_date: "",
      vip_status: "",
      marketing_consent: false,
      data_processing_consent: true,
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const submit = handleSubmit(async (values) => {
    await onSubmit({
      first_name: values.first_name,
      last_name: values.last_name,
      email: values.email || null,
      phone: values.phone || null,
      nationality: values.nationality ? values.nationality.toUpperCase() : null,
      language: values.language || null,
      birth_date: values.birth_date || null,
      vip_status: values.vip_status || null,
      marketing_consent: values.marketing_consent,
      data_processing_consent: values.data_processing_consent,
    });
  });

  return (
    <Modal open={open} onClose={onClose} size="lg">
      <form onSubmit={submit} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">Nouveau client</h2>
          <p className="text-xs text-ink-500">
            Crée une fiche client — utilisée pour les réservations, le CRM et la fidélité.
          </p>
        </header>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">Prénom</span>
            <Input
              {...register("first_name")}
              className={cn("mt-1 w-full", errors.first_name && "border-ruby-300")}
            />
            {errors.first_name && (
              <p className="mt-1 text-xs text-ruby-600">{errors.first_name.message}</p>
            )}
          </label>
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">Nom</span>
            <Input
              {...register("last_name")}
              className={cn("mt-1 w-full", errors.last_name && "border-ruby-300")}
            />
            {errors.last_name && (
              <p className="mt-1 text-xs text-ruby-600">{errors.last_name.message}</p>
            )}
          </label>
        </div>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">Email</span>
          <Input
            type="email"
            {...register("email")}
            className={cn("mt-1 w-full", errors.email && "border-ruby-300")}
          />
          {errors.email && <p className="mt-1 text-xs text-ruby-600">{errors.email.message}</p>}
        </label>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">Téléphone</span>
            <Input {...register("phone")} className="mt-1 w-full" />
          </label>
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Nationalité (ISO 3166-1, 3 lettres)
            </span>
            <Input
              {...register("nationality")}
              maxLength={3}
              className={cn("mt-1 w-full uppercase", errors.nationality && "border-ruby-300")}
              placeholder="CMR"
            />
            {errors.nationality && (
              <p className="mt-1 text-xs text-ruby-600">{errors.nationality.message}</p>
            )}
          </label>
        </div>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Langue (ISO 639-1, 2 lettres)
            </span>
            <Input
              {...register("language")}
              maxLength={2}
              className={cn("mt-1 w-full lowercase", errors.language && "border-ruby-300")}
              placeholder="fr"
            />
            {errors.language && (
              <p className="mt-1 text-xs text-ruby-600">{errors.language.message}</p>
            )}
          </label>
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">Date de naissance</span>
            <Input type="date" {...register("birth_date")} className="mt-1 w-full" />
          </label>
        </div>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">Statut VIP</span>
          <Select {...register("vip_status")} className="mt-1 w-full">
            <option value="">Aucun</option>
            <option value="SILVER">Argent</option>
            <option value="GOLD">Or</option>
            <option value="PLATINUM">Platine</option>
          </Select>
        </label>

        <div className="space-y-2">
          <label className="flex items-center gap-2">
            <input type="checkbox" {...register("data_processing_consent")} className="h-4 w-4" />
            <span className="text-sm text-ink-700">Consentement au traitement des données</span>
          </label>
          <label className="flex items-center gap-2">
            <input type="checkbox" {...register("marketing_consent")} className="h-4 w-4" />
            <span className="text-sm text-ink-700">Consentement aux communications marketing</span>
          </label>
        </div>

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" disabled={submitting} isLoading={submitting}>
            Créer le client
          </Button>
        </div>
      </form>
    </Modal>
  );
}
