"use client";

/**
 * RoomMoveDialog — Sprint M3.
 *
 * Modal pour transférer une réservation vers une autre chambre (rehousing).
 * Le backend TransferRoomAction (Sprint M3 corrigé) :
 *   - update ReservationLine.room_id
 *   - libère l'ancienne chambre en VACANT_DIRTY (housekeeping notifié)
 *   - occupe la nouvelle chambre en OCCUPIED_CLEAN
 *   - le tout dans une transaction atomique
 *
 * Si la nouvelle chambre est assignable (VACANT_CLEAN / VACANT_INSPECTED)
 * le backend accepte. Sinon le backend renvoie 409 / 422.
 *
 * Utilise room.state machine mirror (F5-T5 — isRoomAssignable) pour
 * filtrer la liste des chambres disponibles.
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
  useToast,
} from "@/presentation/primitives";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { useTransferRoom } from "@/features/reservations/presentation/use-reservations";
import { isRoomAssignable, ROOM_STATUSES } from "@/features/room/domain/room";
import { cn } from "@hotel-erp/utils";
import type { Room, RoomStatus, UUID } from "@hotel-erp/domain-types";

const transferSchema = z.object({
  new_room_id: z.string().uuid(),
  reason: z.string().max(500).optional(),
});

type FormValues = z.infer<typeof transferSchema>;

interface Props {
  reservationId: UUID;
  currentRoomId?: UUID | null;
  open: boolean;
  onClose: () => void;
  onTransferred?: (newRoomId: UUID) => void;
}

export function RoomMoveDialog({
  reservationId,
  currentRoomId,
  open,
  onClose,
  onTransferred,
}: Props) {
  const roomsQuery = useRoomList({ per_page: 200 });
  const transferRoom = useTransferRoom();
  const toast = useToast();

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(transferSchema),
    defaultValues: {
      new_room_id: "",
      reason: "",
    },
    mode: "onChange",
  });

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const onSubmit = handleSubmit(async (values) => {
    try {
      const result = await transferRoom.mutateAsync({
        reservationId,
        input: {
          to_room_id: values.new_room_id,
          reason: values.reason || undefined,
        },
      });
      toast.success(`Réservation transférée.`);
      const newRoomId =
        (result as unknown as { lines?: Array<{ room_id?: UUID }> })?.lines?.[0]?.room_id ??
        values.new_room_id;
      onTransferred?.(newRoomId);
      onClose();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : "Erreur lors du transfert.");
    }
  });

  // F5-T5 — use state machine mirror: only show assignable rooms
  // (VACANT_CLEAN, VACANT_INSPECTED), excluding the current room.
  const candidateRooms = (roomsQuery.data?.data ?? []).filter(
    (r: Room) =>
      r.id !== currentRoomId && isRoomAssignable(r.status as RoomStatus),
  );

  return (
    <Sheet open={open} onClose={onClose} side="right">
      <form onSubmit={onSubmit} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">
            Transférer la réservation
          </h2>
          <p className="text-xs text-ink-500">
            L'ancienne chambre sera libérée (VACANT_DIRTY → ménage) et
            la nouvelle chambre sera marquée OCCUPIED_CLEAN. Action
            atomique.
          </p>
        </header>

        {currentRoomId && (
          <div className="rounded-md border border-ink-200 bg-canvas-subtle px-3 py-2">
            <p className="text-xs uppercase tracking-wider text-ink-500">
              Chambre actuelle
            </p>
            <p className="mt-1 text-sm font-mono text-ink-900">
              {currentRoomId.slice(0, 8)}
            </p>
          </div>
        )}

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Nouvelle chambre
          </span>
          <Select
            {...register("new_room_id")}
            className={cn(
              "mt-1 w-full",
              errors.new_room_id && "border-ruby-300",
            )}
          >
            <option value="">— Sélectionner —</option>
            {candidateRooms.map((r: Room) => (
              <option key={r.id} value={r.id}>
                Chambre {r.number} (étage {r.floor ?? "?"}) —{" "}
                {ROOM_STATUSES.includes(r.status as RoomStatus)
                  ? r.status
                  : r.status}
              </option>
            ))}
          </Select>
          {errors.new_room_id && (
            <p className="mt-1 text-xs text-ruby-600">
              {errors.new_room_id.message}
            </p>
          )}
          {candidateRooms.length === 0 && (
            <p className="mt-1 text-xs text-amber-700">
              Aucune chambre assignable actuellement (toutes occupees ou
              bloquees).
            </p>
          )}
        </label>

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Motif (optionnel)
          </span>
          <Input
            {...register("reason")}
            maxLength={500}
            className="mt-1 w-full"
            placeholder="Ex: fuite signalée par le client, demande de changement..."
          />
        </label>

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" disabled={isSubmitting}>
            {isSubmitting ? "Transfert..." : "Transférer"}
          </Button>
        </div>
      </form>
    </Sheet>
  );
}