"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Wrench } from "lucide-react";
import {
  Button,
  Input,
  Textarea,
  Select,
  Sheet,
  useToast,
} from "@/presentation/primitives";
import { useOpenMaintenanceTicket } from "./use-maintenance-mutations";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { createMaintenanceTicketSchema } from "../schemas/maintenance.schema";
import {
  PRIORITY_LABELS,
} from "../domain/maintenance";
import { cn } from "@hotel-erp/utils";
import type { MaintenancePriority } from "@hotel-erp/domain-types";

const PRIORITY_OPTIONS: MaintenancePriority[] = [
  "LOW",
  "NORMAL",
  "HIGH",
  "URGENT",
];

type FormValues = z.infer<typeof createMaintenanceTicketSchema>;

export interface OpenTicketDialogProps {
  open: boolean;
  onClose: () => void;
  defaultRoomId?: string;
}

/**
 * Modal for opening a maintenance ticket.
 *
 * F5-T1 — react-hook-form + zodResolver for real-time validation.
 * Mirrors `OpenMaintenanceTicketRequest` rules:
 *   room_id      required, uuid, fetched from the live rooms list
 *   title        required, 3..128 chars
 *   description  required, 10..2000 chars (from Zod schema)
 *   priority     one of LOW/NORMAL/HIGH/URGENT (default NORMAL)
 *   category     one of the 8 maintenance categories
 *   assigned_to  optional, uuid (NOT exposed in UI — see backlog)
 */
export function OpenTicketDialog({
  open,
  onClose,
  defaultRoomId,
}: OpenTicketDialogProps) {
  const { data: roomsResp } = useRoomList({ per_page: 100 });
  const rooms = roomsResp?.data ?? [];
  const open_ = useOpenMaintenanceTicket();

  const {
    register,
    handleSubmit,
    reset,
    setValue,
    watch,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(createMaintenanceTicketSchema),
    defaultValues: {
      room_id: defaultRoomId ?? "",
      title: "",
      description: "",
      priority: "NORMAL",
      category: "OTHER",
    },
    mode: "onChange",
  });

  // Sync defaultRoomId when it changes (e.g. opened from a specific room).
  React.useEffect(() => {
    if (defaultRoomId) setValue("room_id", defaultRoomId);
  }, [defaultRoomId, setValue]);

  const onSubmit = handleSubmit(async (values) => {
    if (!values.room_id) {
      return;
    }
    await open_.mutateAsync({
      room_id: values.room_id,
      title: values.title,
      description: values.description,
      priority: values.priority,
      category: values.category,
      assigned_to_user_id: null,
    });
    reset();
    onClose();
  });

  return (
    <Sheet open={open} onClose={onClose} side="right">
      <form
        onSubmit={onSubmit}
        className="flex flex-col gap-5 px-6 pb-8 pt-6"
      >
        <header className="flex items-center gap-3 border-b border-ink-100 pb-4">
          <div className="grid h-10 w-10 place-items-center rounded-md bg-gold-50 text-gold-700">
            <Wrench className="h-5 w-5" />
          </div>
          <div>
            <h2 className="font-display text-lg text-ink-900">
              Nouveau ticket maintenance
            </h2>
            <p className="text-xs text-ink-500">
              Crée un ticket OPEN — le technicien le prendra en charge.
            </p>
          </div>
        </header>

        <div className="space-y-4">
          {/* Room */}
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Chambre
            </span>
            <Select
              {...register("room_id")}
              className={cn(
                "mt-1 w-full",
                errors.room_id && "border-ruby-300",
              )}
            >
              <option value="">— Sélectionner —</option>
              {rooms.map((r) => (
                <option key={r.id} value={r.id}>
                  Chambre {r.number} (étage {r.floor ?? "?"})
                </option>
              ))}
            </Select>
            {errors.room_id && (
              <p className="mt-1 text-xs text-ruby-600">
                {errors.room_id.message}
              </p>
            )}
          </label>

          {/* Title */}
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Titre
            </span>
            <Input
              {...register("title")}
              maxLength={128}
              className={cn("mt-1 w-full", errors.title && "border-ruby-300")}
              placeholder="Ex: Fuite robinet salle de bain"
            />
            {errors.title && (
              <p className="mt-1 text-xs text-ruby-600">
                {errors.title.message}
              </p>
            )}
          </label>

          {/* Description */}
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Description
            </span>
            <Textarea
              {...register("description")}
              maxLength={2000}
              rows={4}
              className={cn(
                "mt-1 w-full",
                errors.description && "border-ruby-300",
              )}
              placeholder="Détails de la panne, observations, équipements impactés..."
            />
            {errors.description && (
              <p className="mt-1 text-xs text-ruby-600">
                {errors.description.message}
              </p>
            )}
          </label>

          {/* Priority + Category in 2 columns */}
          <div className="grid grid-cols-2 gap-3">
            <label className="block">
              <span className="text-xs uppercase tracking-wider text-ink-500">
                Priorité
              </span>
              <Select
                {...register("priority")}
                className={cn(
                  "mt-1 w-full",
                  errors.priority && "border-ruby-300",
                )}
              >
                {PRIORITY_OPTIONS.map((p) => (
                  <option key={p} value={p}>
                    {PRIORITY_LABELS[p]}
                  </option>
                ))}
              </Select>
            </label>
            <label className="block">
              <span className="text-xs uppercase tracking-wider text-ink-500">
                Catégorie
              </span>
              <Select
                {...register("category")}
                className={cn(
                  "mt-1 w-full",
                  errors.category && "border-ruby-300",
                )}
              >
                <option value="PLUMBING">Plomberie</option>
                <option value="ELECTRICAL">Électricité</option>
                <option value="HVAC">Climatisation / Chauffage</option>
                <option value="FURNITURE">Mobilier</option>
                <option value="APPLIANCE">Électroménager</option>
                <option value="STRUCTURAL">Structure</option>
                <option value="OTHER">Autre</option>
              </Select>
            </label>
          </div>
        </div>

        <footer className="flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button type="button" variant="outline" onClick={onClose} disabled={isSubmitting}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            disabled={isSubmitting}
            leftIcon={<Wrench className="h-4 w-4" />}
          >
            {isSubmitting ? "Création..." : "Créer le ticket"}
          </Button>
        </footer>
      </form>
    </Sheet>
  );
}