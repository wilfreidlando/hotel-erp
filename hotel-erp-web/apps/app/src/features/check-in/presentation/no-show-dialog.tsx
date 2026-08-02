"use client";

/**
 * Sprint F2-T3 — No-show confirmation dialog.
 *
 * Shown from the reservation list when the user clicks the "Marquer
 * no-show" icon. The dialog collects the operator's reason and calls
 * `useMarkNoShow` which posts to the backend (MarkNoShowAction).
 *
 * The backend computes the no-show penalty from the configured
 * `NoShowPolicy` (penalty_type = first_night / percent / fixed /
 * none) and posts a MANUAL charge on the folio.
 */

import * as React from "react";
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetDescription,
  SheetFooter,
  Button,
  useToast,
} from "@/presentation/primitives";
import { useMarkNoShow } from "./use-check-in-out";
import { noShowSchema } from "../schemas/check-in.schema";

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
  const [reason, setReason] = React.useState("");
  const [error, setError] = React.useState<string | null>(null);
  const markNoShow = useMarkNoShow(reservationId);
  const toast = useToast();

  const handleSubmit = async (ev: React.FormEvent) => {
    ev.preventDefault();
    const parsed = noShowSchema.safeParse({ reason });
    if (!parsed.success) {
      setError(parsed.error.errors[0]?.message ?? "Formulaire invalide.");
      return;
    }
    setError(null);
    try {
      await markNoShow.mutateAsync({ reason: parsed.data.reason });
      toast.success(`Réservation ${reservationReference} marquée no-show.`);
      onSuccess();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : "Erreur lors du no-show.");
    }
  };

  return (
    <Sheet open onClose={onClose} side="right">
      <SheetContent>
        <form onSubmit={handleSubmit}>
          <SheetHeader>
            <SheetTitle>Marquer comme no-show</SheetTitle>
            <SheetDescription>
              La réservation <span className="font-mono">{reservationReference}</span>{" "}
              sera marquée NO_SHOW et la chambre sera libérée. Une
              pénalité sera appliquée au folio selon votre politique
              NoShowPolicy.
            </SheetDescription>
          </SheetHeader>

          <div className="space-y-3 px-6 py-4">
            <label
              htmlFor="reason"
              className="block text-sm font-medium text-ink-700"
            >
              Motif (obligatoire, 3 caractères min.)
            </label>
            <textarea
              id="reason"
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              maxLength={500}
              rows={3}
              className="w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
              placeholder="Ex: client absent après 2h de dépassement, aucune communication..."
            />
            <p className="text-xs text-ink-500">{reason.length}/500</p>
            {error && <p className="text-xs text-ruby-600">{error}</p>}
          </div>

          <SheetFooter>
            <Button
              type="button"
              variant="outline"
              onClick={onClose}
              disabled={markNoShow.isPending}
            >
              Annuler
            </Button>
            <Button
              type="submit"
              variant="danger"
              disabled={markNoShow.isPending}
            >
              {markNoShow.isPending ? "Confirmation..." : "Confirmer no-show"}
            </Button>
          </SheetFooter>
        </form>
      </SheetContent>
    </Sheet>
  );
}