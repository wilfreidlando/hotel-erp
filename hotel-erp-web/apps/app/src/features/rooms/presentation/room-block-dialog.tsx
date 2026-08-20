"use client";

/**
 * RoomBlockDialog — Sprint F5-T1 + F5-T5.
 *
 * Modal for blocking a room (OOO / maintenance / staff hold) with a
 * reason and an optional `blocked_until` date. Uses the room state
 * machine mirror (F5-T5 — `isRoomAssignable()` from
 * features/room/domain/room.ts) to disable the action for rooms that
 * are already out-of-service or blocked.
 *
 * Validation via the F5-T1 Zod schema (`blockRoomSchema`).
 *
 * Chantier 16 — Vague 1 (M2-17) : la branche « Libérer » était
 * présentée à tort pour les chambres en `cleaning_in_progress` (non
 * bloquées). Le prédicat `!isRoomAssignable()` ramenait `true` pour
 * les états `cleaning_in_progress`, `vacant_dirty`, `blocked`,
 * `out_of_service`, `out_of_order` — tous mélangés. Faux-message
 * corrigé par une branche dédiée pour `cleaning_in_progress` (la
 * chambre est en transition housekeeping, pas en blocage).
 *
 * Le libellé du statut est affiché en français métier (registre
 * central `ROOM_STATUS_LABEL`) — plus la valeur brute snake_case.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  Button,
  Input,
  Modal,
  useToast,
} from "@/presentation/primitives";
import { useBlockRoom, useUnblockRoom } from "./use-room-mutations";
import { blockRoomSchema } from "../schemas/room.schema";
import { isRoomAssignable } from "@/features/room/domain/room";
import { ROOM_STATUS_LABEL } from "@/presentation/status/status-registry";
import { cn } from "@hotel-erp/utils";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { Room, RoomStatus } from "@hotel-erp/domain-types";

type FormValues = z.infer<typeof blockRoomSchema>;

interface Props {
  room: Room;
  open: boolean;
  onClose: () => void;
}

export function RoomBlockDialog({ room, open, onClose }: Props) {
  const blockRoom = useBlockRoom();
  const unblockRoom = useUnblockRoom();
  const toast = useToast();

  const status = room.status as RoomStatus;
  const isInHousekeeping = status === "cleaning_in_progress";
  const isReallyBlocked = status === "blocked";
  const isOutOfService =
    status === "out_of_service" || status === "out_of_order";
  const isAssignable = isRoomAssignable(status);

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(blockRoomSchema),
    defaultValues: {
      reason: "MAINTENANCE",
      blocked_until: null,
      notes: null,
    },
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const onBlock = handleSubmit(async (values) => {
    try {
      await blockRoom.mutateAsync({
        id: room.id,
        reason: values.reason,
        until: values.blocked_until ?? undefined,
      });
      toast.success(`Chambre ${room.number} bloquée.`);
      onClose();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "le blocage de la chambre"));
    }
  });

  const onUnblock = async () => {
    try {
      await unblockRoom.mutateAsync({
        id: room.id,
        reason: "Libérée",
      });
      toast.success(`Chambre ${room.number} libérée.`);
      onClose();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "la libération de la chambre"));
    }
  };

  // Libellé métier — le registre central est la source de vérité
  // (cf. ADR-0043 §3 et `audit front M2` du 17 août 2026 : fini
  // le rendu brut snake_case dans l'UI).
  const statusLabel = ROOM_STATUS_LABEL[status] ?? status;

  return (
    <Modal open={open} onClose={onClose} size="lg">
      <form onSubmit={onBlock} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">
            Chambre {room.number}
          </h2>
          <p className="text-xs text-ink-500">
            Statut actuel : <strong>{statusLabel}</strong>
          </p>
        </header>

        {/* Chantier 16 — Vague 1 (M2-17) : une chambre en
            transition ménage (cleaning_in_progress) n'est PAS
            bloquée, elle est juste en cours de nettoyage. La
            gouvernante la débloquera d'elle-même (bouton
            « Marquer comme nette »). On bloque le formulaire
            avec un message exact, pas « chambre bloquée ». */}
        {isInHousekeeping ? (
          <div className="rounded-md border border-sky-200 bg-sky-50/40 p-4 space-y-2">
            <p className="text-sm text-ink-900 font-medium">
              Chambre en cours de nettoyage
            </p>
            <p className="text-xs text-ink-600">
              Cette chambre n'est pas bloquée : une tâche de ménage
              est en cours. La gouvernante la repassera en
              « Libre / Propre » une fois le nettoyage terminé.
              Vous pouvez aussi <strong>l'attribuer</strong> à une
              réservation si nécessaire.
            </p>
            <div className="flex justify-end gap-2 pt-2">
              <Button type="button" variant="outline" onClick={onClose}>
                Fermer
              </Button>
            </div>
          </div>
        ) : isReallyBlocked || isOutOfService ? (
          <div className="space-y-3">
            <p className="text-sm text-ink-700">
              Cette chambre est actuellement{" "}
              <strong>{isReallyBlocked ? "bloquée" : "hors service"}</strong>.
              Souhaitez-vous la libérer ?
            </p>
            <div className="flex justify-end gap-2">
              <Button type="button" variant="outline" onClick={onClose}>
                Annuler
              </Button>
              <Button
                type="button"
                variant="primary"
                onClick={onUnblock}
                disabled={unblockRoom.isPending}
              >
                {unblockRoom.isPending ? "Libération..." : "Libérer la chambre"}
              </Button>
            </div>
          </div>
        ) : (
          <>
            <label className="block">
              <span className="text-xs uppercase tracking-wider text-ink-500">
                Motif
              </span>
              <select
                {...register("reason")}
                className={cn(
                  "mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm",
                  errors.reason && "border-ruby-300",
                )}
              >
                <option value="MAINTENANCE">Maintenance</option>
                <option value="OUT_OF_ORDER">Hors d'usage</option>
                <option value="DIRTY">À nettoyer</option>
                <option value="VIP_HOLD">Réservation VIP</option>
                <option value="STAFF_HOLD">Réservation personnel</option>
              </select>
              {errors.reason && (
                <p className="mt-1 text-xs text-ruby-600">
                  {errors.reason.message}
                </p>
              )}
            </label>

            <label className="block">
              <span className="text-xs uppercase tracking-wider text-ink-500">
                Jusqu'au (optionnel)
              </span>
              <Input
                type="datetime-local"
                {...register("blocked_until")}
                className={cn(
                  "mt-1 w-full",
                  errors.blocked_until && "border-ruby-300",
                )}
              />
              {errors.blocked_until && (
                <p className="mt-1 text-xs text-ruby-600">
                  {errors.blocked_until.message}
                </p>
              )}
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
                placeholder="Détails supplémentaires..."
              />
            </label>

            <div className="flex justify-end gap-2 pt-4">
              <Button type="button" variant="outline" onClick={onClose}>
                Annuler
              </Button>
              <Button type="submit" variant="destructive" disabled={isSubmitting || !isAssignable}>
                {isSubmitting ? "Blocage..." : "Bloquer la chambre"}
              </Button>
            </div>
          </>
        )}
      </form>
    </Modal>
  );
}
