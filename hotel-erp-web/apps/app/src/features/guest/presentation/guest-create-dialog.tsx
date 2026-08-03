"use client";

/**
 * GuestCreateDialog — Sprint F5-T1.
 *
 * Modal for creating a guest. RHF + zodResolver wired against
 * `createGuestSchema`.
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
import { useCreateGuest } from "@/features/guest/hooks/use-guest-mutations";
import { createGuestSchema } from "../schemas/guest.schema";
import { cn } from "@hotel-erp/utils";

type FormValues = z.infer<typeof createGuestSchema>;

interface Props {
  open: boolean;
  onClose: () => void;
  onSuccess?: (guestId: string) => void;
}

export function GuestCreateDialog({ open, onClose, onSuccess }: Props) {
  const createGuest = useCreateGuest();

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(createGuestSchema),
    defaultValues: {
      first_name: "",
      last_name: "",
      email: "",
      phone: "",
      country_code: "",
      vip: false,
      notes: null,
      blacklisted: false,
      blacklist_reason: null,
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const onSubmit = handleSubmit(async (values) => {
    const created = await createGuest.mutateAsync(values);
    onSuccess?.(String(created.id));
    reset();
    onClose();
  });

  return (
    <Sheet open={open} onClose={onClose} side="right">
      <form onSubmit={onSubmit} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">Nouveau client</h2>
          <p className="text-xs text-ink-500">
            Crée une fiche client — utilisé pour les réservations, le CRM
            et la fidélité.
          </p>
        </header>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Prénom
            </span>
            <Input
              {...register("first_name")}
              className={cn("mt-1 w-full", errors.first_name && "border-ruby-300")}
            />
            {errors.first_name && (
              <p className="mt-1 text-xs text-ruby-600">{errors.first_name.message}</p>
            )}
          </label>
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Nom
            </span>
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
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Email
          </span>
          <Input
            type="email"
            {...register("email")}
            className={cn("mt-1 w-full", errors.email && "border-ruby-300")}
          />
          {errors.email && (
            <p className="mt-1 text-xs text-ruby-600">{errors.email.message}</p>
          )}
        </label>

        <div className="grid grid-cols-2 gap-3">
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Téléphone
            </span>
            <Input
              {...register("phone")}
              className={cn("mt-1 w-full", errors.phone && "border-ruby-300")}
            />
          </label>
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Pays (ISO 3166-1)
            </span>
            <Input
              {...register("country_code")}
              maxLength={2}
              className="mt-1 w-full uppercase"
              placeholder="FR"
            />
            {errors.country_code && (
              <p className="mt-1 text-xs text-ruby-600">{errors.country_code.message}</p>
            )}
          </label>
        </div>

        <label className="flex items-center gap-2">
          <input type="checkbox" {...register("vip")} className="h-4 w-4" />
          <span className="text-sm text-ink-700">Client VIP</span>
        </label>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Notes (optionnel)
          </span>
          <textarea
            {...register("notes")}
            rows={2}
            maxLength={2000}
            className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
          />
        </label>

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" disabled={isSubmitting}>
            {isSubmitting ? "Création..." : "Créer le client"}
          </Button>
        </div>
      </form>
    </Sheet>
  );
}