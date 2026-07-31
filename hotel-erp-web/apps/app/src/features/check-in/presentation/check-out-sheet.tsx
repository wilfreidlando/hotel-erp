"use client";

/**
 * Check-out sheet (M14 — front desk). Closes the folio + moves the
 * room to VACANT_DIRTY + transitions the reservation to CHECKED_OUT.
 *
 * If the folio has a non-zero balance, the backend throws
 * FolioNotBalancedException. We surface that as a clear error
 * message directing the operator to post the missing payment first.
 */
import * as React from "react";
import { Button } from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useCheckOut } from "./use-check-in-out";

interface CheckOutSheetProps {
  reservationId: string;
  outstandingBalance?: string;
  currency?: string;
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function CheckOutSheet({
  reservationId,
  outstandingBalance,
  currency = "EUR",
  onClose,
  onSuccess,
}: CheckOutSheetProps) {
  const checkOut = useCheckOut(reservationId);
  const [error, setError] = React.useState<string | null>(null);

  const hasOutstanding =
    outstandingBalance !== undefined && parseFloat(outstandingBalance) > 0;

  const submit = React.useCallback(async () => {
    setError(null);
    try {
      await checkOut.mutateAsync({});
      onSuccess?.(reservationId);
      onClose();
    } catch (err) {
      setError(
        err instanceof Error ? err.message : "Erreur lors du check-out.",
      );
    }
  }, [checkOut, reservationId, onSuccess, onClose]);

  return (
    <Modal title="Check-out" onClose={onClose}>
      <div className="space-y-4">
        <p className="text-sm text-ink-700">
          Confirmez le départ du client. La chambre passera en
          VACANT_DIRTY (à nettoyer).
        </p>

        {outstandingBalance !== undefined && (
          <div className="rounded-md border border-ink-200 bg-canvas-subtle px-3 py-2">
            <p className="text-xs uppercase tracking-wider text-ink-500">
              Solde folio
            </p>
            <p className="mt-1 font-mono text-lg tabular-nums text-ink-900">
              {parseFloat(outstandingBalance).toFixed(2)} {currency}
            </p>
          </div>
        )}

        {hasOutstanding && (
          <p className="text-sm text-ruby-700 bg-ruby-50 border border-ruby-200 rounded-md px-3 py-2">
            Le folio n'est pas soldé. Encaisser les paiements
            manquants avant le check-out.
          </p>
        )}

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
            disabled={checkOut.isPending || hasOutstanding}
          >
            {checkOut.isPending ? "Check-out..." : "Confirmer le check-out"}
          </Button>
        </div>
      </div>
    </Modal>
  );
}
