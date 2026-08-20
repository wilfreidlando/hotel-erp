"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Wrench, AlertTriangle } from "lucide-react";
import {
  Button,
  Input,
  Textarea,
  Select,
  Modal,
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
  const toast = useToast();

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
      is_critical: false,
      category: "OTHER",
    },
    mode: "onChange",
  });

  // Sync defaultRoomId when it changes (e.g. opened from a specific room).
  React.useEffect(() => {
    if (defaultRoomId) setValue("room_id", defaultRoomId);
  }, [defaultRoomId, setValue]);

  // Chantier 16 — Vague 2 (M2-14) — edge case : si l'utilisateur ferme
  // le dialogue via Échap, backdrop ou Annuler, l'état du
  // formulaire doit être réinitialisé. Sans ce useEffect, ouvrir
  // à nouveau le dialogue pré-cocherait la criticité — risque
  // opérationnel : un opérateur ouvre par erreur avec une case
  // critique pré-cochée.
  React.useEffect(() => {
    if (!open) {
      reset();
    }
  }, [open, reset]);

  const onSubmit = handleSubmit(async (values) => {
    // Chantier 16 — Vague 2 (M2-14) : le toast est `warning`
    // (et non `success`) si le ticket ouvert est critique, pour
    // confirmer à l'opérateur que la chambre va être bloquée. C'est
    // un acte opérationnel fort qui mérite un signal visuel différencié.
    await open_.mutateAsync({
      room_id: values.room_id,
      title: values.title,
      description: values.description,
      priority: values.priority,
      is_critical: values.is_critical,
      expected_return_date: values.is_critical ? values.expected_return_date : null,
      category: values.category,
      assigned_to_user_id: null,
    });
    if (values.is_critical) {
      toast.warning(
        `Ticket critique ouvert. La chambre est bloquée à la vente.`,
      );
    } else {
      toast.success(`Ticket ouvert : ${values.title}`);
    }
    reset();
    onClose();
  });

  return (
    <Modal open={open} onClose={onClose} size="lg">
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

          {/* Chantier 16 — Vague 2 (M16-3 / M2-14) : case à cocher
              « criticité » — bloque la chambre à la vente jusqu'à
              résolution. À cocher pour les pannes sécurité / hygiène
              (fuite, panne électrique majeure, dégât des eaux,
              risque client). La priorité (URGENT, etc.) reste
              distincte — une panne URGENT non-critique (ex. bruit)
              ne bloque pas la chambre. */}
            <label className="flex items-start gap-3 rounded-md border border-amber-300 bg-amber-50/40 p-3 cursor-pointer hover:bg-amber-50 transition-colors">
              <input
                type="checkbox"
                {...register("is_critical")}
                className="mt-0.5 h-4 w-4 rounded border-ink-300 text-ruby-600 focus:ring-ruby-500 focus:ring-offset-amber-50"
                data-testid="is-critical-checkbox"
                disabled={isSubmitting}
              />
            <div className="flex-1 min-w-0">
              <div className="text-label font-medium text-ink-900">
                Panne critique — bloque la chambre à la vente
              </div>
              <p className="text-mention text-ink-600 mt-0.5">
                Cochez pour les situations où la chambre ne doit plus
                être attribuée : sécurité, hygiène, dégât des eaux
                non confiné, panne électrique majeure. La chambre
                reste bloquée tant que le ticket n'est pas clos.
              </p>
            </div>
          </label>

          {/* Chantier 16 — Vague 2 (M2-14) : encart dynamique qui
              n'apparaît QUE quand la case est cochée. C'est un
              engagement ferme — l'opérateur doit voir « cette
              action bloquera la chambre » au moment où il coche,
              pas avant. Encart rouge pour signaler le coût
              opérationnel (sans abuser du rouge — c'est le seul
              endroit pertinent). */}
          {watch("is_critical") ? (
            <div
              className="flex flex-col gap-3 rounded-md border border-ruby-200 bg-ruby-50 p-3"
              role="alert"
            >
              <div className="flex items-start gap-3">
                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-ruby-600" />
                <div className="text-sm text-ruby-800">
                  Cette action bloquera la chambre à la vente jusqu'à
                  clôture du ticket. Le réceptionniste ne pourra plus
                  l'attribuer à une réservation.
                </div>
              </div>
              <label className="block">
                <span className="text-xs uppercase tracking-wider text-ruby-700">
                  Date de retour prévisionnelle
                </span>
                <Input
                  type="date"
                  {...register("expected_return_date")}
                  min={new Date().toISOString().slice(0, 10)}
                  className={cn(
                    "mt-1 w-full",
                    errors.expected_return_date && "border-ruby-300",
                  )}
                />
                {errors.expected_return_date && (
                  <p className="mt-1 text-xs text-ruby-600">
                    {errors.expected_return_date.message}
                  </p>
                )}
              </label>
            </div>
          ) : null}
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
    </Modal>
  );
}