"use client";

/**
 * Check-in sheet (M14 — front desk). Triggered from the
 * reservation list / detail. Asks for a room + optional idempotency
 * key, then calls `useCheckIn` which mutates the reservation state.
 *
 * Visual follows the existing `SettleModal` pattern (gold border on
 * primary action, monospace totals, sub-2-clicks-to-confirm).
 */
import * as React from "react";
import { Button } from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useCheckIn } from "./use-check-in-out";

interface Room {
  id: string;
  number: string;
  status?: string;
}

interface CheckInSheetProps {
  reservationId: string;
  availableRooms: Room[];
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function CheckInSheet({
  reservationId,
  availableRooms,
  onClose,
  onSuccess,
}: CheckInSheetProps) {
  const checkIn = useCheckIn(reservationId);
  const [roomId, setRoomId] = React.useState<string>(
    availableRooms[0]?.id ?? "",
  );
  const [error, setError] = React.useState<string | null>(null);

  const submit = React.useCallback(async () => {
    if (!roomId) {
      setError("Sélectionnez une chambre.");
      return;
    }
    setError(null);
    try {
      await checkIn.mutateAsync({ room_id: roomId });
      onSuccess?.(reservationId);
      onClose();
    } catch (err) {
      setError(
        err instanceof Error ? err.message : "Erreur lors du check-in.",
      );
    }
  }, [roomId, checkIn, reservationId, onSuccess, onClose]);

  return (
    <Modal title="Check-in" onClose={onClose}>
      <div className="space-y-4">
        <p className="text-sm text-ink-700">
          Sélectionnez la chambre attribuée à cette réservation.
        </p>

        <div className="space-y-2">
          <label className="block text-xs font-medium uppercase tracking-wider text-ink-500">
            Chambre
          </label>
          <select
            value={roomId}
            onChange={(e) => setRoomId(e.target.value)}
            className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm"
          >
            {availableRooms.length === 0 && (
              <option value="">(aucune chambre assignable)</option>
            )}
            {availableRooms.map((r) => (
              <option key={r.id} value={r.id}>
                {r.number} {r.status ? `(${r.status})` : null}
              </option>
            ))}
          </select>
        </div>

        {error && (
          <p className="text-sm text-ruby-700 bg-ruby-50 border border-ruby-200 rounded-md px-3 py-2">
            {error}
          </p>
        )}

        <div className="flex justify-end gap-2">
          <Button variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            onClick={submit}
            disabled={checkIn.isPending || !roomId}
          >
            {checkIn.isPending ? "Check-in..." : "Confirmer le check-in"}
          </Button>
        </div>
      </div>
    </Modal>
  );
}
