"use client";

/**
 * CancelReservationDialog — Chantier 22 (M9-É14).
 *
 * `useCancelReservation` existait déjà (`use-reservations.ts`) mais
 * n'était appelé nulle part — la cellule Actions de
 * `reservation-list-page.tsx` ignorait silencieusement l'action
 * "cancel" pourtant retournée par `availableReservationActions()`
 * pour DRAFT/PENDING/CONFIRMED/GUARANTEED/PENDING_REALLOCATION.
 *
 * Calque du pattern déjà en place pour le no-show
 * (`no-show-dialog.tsx`) : une annulation de réservation est une
 * action destructrice (règle interfaces.md — confirmation
 * obligatoire) qui laisse une trace (motif requis).
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  Modal,
  ModalDescription,
  ModalFooter,
  Button,
  useToast,
} from "@/presentation/primitives";
import { useCancelReservation } from "./use-reservations";
import { cancelReservationSchema } from "../schemas/reservation.schema";
import { friendlyApiMessage } from "@/presentation/use-api-error";

type CancelValues = z.infer<typeof cancelReservationSchema>;

interface Props {
  reservationId: string;
  reservationReference: string;
  onClose: () => void;
  onSuccess: () => void;
}

export function CancelReservationDialog({
  reservationId,
  reservationReference,
  onClose,
  onSuccess,
}: Props) {
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
    reset,
  } = useForm<CancelValues>({
    resolver: zodResolver(cancelReservationSchema),
    defaultValues: { reason: "" },
  });
  const cancelReservation = useCancelReservation();
  const toast = useToast();

  const onSubmit = handleSubmit(async (values) => {
    try {
      await cancelReservation.mutateAsync({
        id: reservationId,
        input: { reason: values.reason },
      });
      toast.success(`Réservation ${reservationReference} annulée.`);
      reset({ reason: "" });
      onSuccess();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "l'annulation de la réservation"));
    }
  });

  return (
    <Modal onClose={onClose} title="Annuler la réservation">
      <form onSubmit={onSubmit}>
        <div className="px-6 pt-4">
          <ModalDescription>
            La réservation <span className="font-mono">{reservationReference}</span>{" "}
            sera annulée. La politique d'annulation applicable
            détermine automatiquement les pénalités éventuelles,
            imputées sur le folio.
          </ModalDescription>
        </div>

        <div className="space-y-3 px-6 py-4">
          <label
            htmlFor="cancel-reason"
            className="block text-sm font-medium text-ink-700"
          >
            Motif (obligatoire, 3 caractères min.)
          </label>
          <textarea
            id="cancel-reason"
            {...register("reason")}
            maxLength={500}
            rows={3}
            className={`w-full rounded-md border bg-canvas px-3 py-2 text-sm ${
              errors.reason ? "border-ruby-300" : "border-ink-200"
            }`}
            placeholder="Ex: demande du client, erreur de saisie, remplacement par une nouvelle réservation..."
          />
          <div className="flex items-center justify-between">
            <p className="text-xs text-ink-500">
              {errors.reason ? (
                <span className="text-ruby-600">{errors.reason.message}</span>
              ) : (
                <span>Indiquez la raison (3 caractères minimum).</span>
              )}
            </p>
            <p className="text-xs text-ink-400">max 500</p>
          </div>
        </div>

        <ModalFooter>
          <Button
            type="button"
            variant="outline"
            onClick={onClose}
            disabled={isSubmitting}
          >
            Renoncer
          </Button>
          <Button type="submit" variant="destructive" disabled={isSubmitting}>
            {isSubmitting ? "Annulation..." : "Confirmer l'annulation"}
          </Button>
        </ModalFooter>
      </form>
    </Modal>
  );
}
