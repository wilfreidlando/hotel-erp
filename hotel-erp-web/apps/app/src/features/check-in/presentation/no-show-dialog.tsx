"use client";

/**
 * Sprint F2-T3 + F5-T1 — No-show confirmation dialog.
 *
 * Shown from the reservation list when the user clicks the "Marquer
 * no-show" icon. The dialog collects the operator's reason and calls
 * `useMarkNoShow` which posts to the backend (MarkNoShowAction).
 *
 * The backend computes the no-show penalty from the configured
 * `NoShowPolicy` (penalty_type = first_night / percent / fixed /
 * none) and posts a MANUAL charge on the folio.
 *
 * Sprint F5-T1 — react-hook-form + zodResolver for real-time
 * validation (3-500 chars, error message shown as soon as the user
 * types past the minimum length).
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
import { useMarkNoShow } from "./use-check-in-out";
import { noShowSchema } from "../schemas/check-in.schema";
import { friendlyApiMessage } from "@/presentation/use-api-error";

type NoShowValues = z.infer<typeof noShowSchema>;

interface Props {
  reservationId: string;
  reservationReference: string;
  onClose: () => void;
  onSuccess: () => void;
}

export function NoShowDialog({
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
  } = useForm<NoShowValues>({
    resolver: zodResolver(noShowSchema),
    defaultValues: { reason: "" },
  });
  const markNoShow = useMarkNoShow(reservationId);
  const toast = useToast();

  const onSubmit = handleSubmit(async (values) => {
    try {
      await markNoShow.mutateAsync({ reason: values.reason });
      toast.success(`Réservation ${reservationReference} marquée no-show.`);
      reset({ reason: "" });
      onSuccess();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "le marquage no-show"));
    }
  });

  return (
    <Modal onClose={onClose} title="Marquer comme no-show">
      <form onSubmit={onSubmit}>
        <div className="px-6 pt-4">
          <ModalDescription>
            La réservation <span className="font-mono">{reservationReference}</span>{" "}
            sera marquée comme non présentée et la chambre sera libérée.
            Une pénalité sera appliquée au compte du client selon la
            politique de l'établissement.
          </ModalDescription>
        </div>

        <div className="space-y-3 px-6 py-4">
          <label
            htmlFor="reason"
            className="block text-sm font-medium text-ink-700"
          >
            Motif (obligatoire, 3 caractères min.)
          </label>
          <textarea
            id="reason"
            {...register("reason")}
            maxLength={500}
            rows={3}
            className={`w-full rounded-md border bg-canvas px-3 py-2 text-sm ${
              errors.reason ? "border-ruby-300" : "border-ink-200"
            }`}
            placeholder="Ex: client absent après 2h de dépassement, aucune communication..."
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
            Annuler
          </Button>
          <Button
            type="submit"
            variant="destructive"
            disabled={isSubmitting}
          >
            {isSubmitting ? "Confirmation..." : "Confirmer no-show"}
          </Button>
        </ModalFooter>
      </form>
    </Modal>
  );
}