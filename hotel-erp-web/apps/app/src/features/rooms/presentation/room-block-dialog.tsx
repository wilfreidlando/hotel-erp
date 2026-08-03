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
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  Button,
  Input,
  Sheet,
  useToast,
} from "@/presentation/primitives";
import { useBlockRoom, useUnblockRoom } from "./use-room-mutations";
import { blockRoomSchema } from "../schemas/room.schema";
import { isRoomAssignable } from "@/features/room/domain/room";
import { cn } from "@hotel-erp/utils";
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

  const isAlreadyBlocked = !isRoomAssignable(room.status as RoomStatus);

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
        notes: values.notes ?? undefined,
      });
      toast.success(`Chambre ${room.number} bloquée.`);
      onClose();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : "Erreur lors du blocage.");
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
      toast.error(e instanceof Error ? e.message : "Erreur lors de la libération.");
    }
  };

  return (
    <Sheet open={open} onClose={onClose} side="right">
      <form onSubmit={onBlock} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">
            Chambre {room.number}
          </h2>
          <p className="text-xs text-ink-500">
            Statut actuel : <strong>{room.status}</strong>
          </p>
        </header>

        {isAlreadyBlocked ? (
          <div className="space-y-3">
            <p className="text-sm text-ink-700">
              Cette chambre est actuellement bloquée. Souhaitez-vous la
              libérer ?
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
              <Button type="submit" variant="danger" disabled={isSubmitting}>
                {isSubmitting ? "Blocage..." : "Bloquer la chambre"}
              </Button>
            </div>
          </>
        )}
      </form>
    </Sheet>
  );
}