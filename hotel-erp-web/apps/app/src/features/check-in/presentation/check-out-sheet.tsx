"use client";

/**
 * Check-out sheet (M14 — front desk). Closes the folio + moves the
 * room to VACANT_DIRTY + transitions the reservation to CHECKED_OUT.
 *
 * Sprint F2-T2 (split) — instead of inline payment form, the sheet
 * opens a separate {@link PaymentDialog} modal when the operator
 * clicks "Encaisser". This keeps responsibilities clean:
 *   - CheckOutSheet = orchestration only (folio close + room status +
 *     reservation transition + satisfaction)
 *   - PaymentDialog = payment recording + split-bill
 *
 * The sheet disables the "Confirmer" button until folio balance = 0.
 *
 * If the backend still rejects (FOLIO_NOT_BALANCED 409), the error
 * surfaces inline directing the operator to record the missing
 * payment.
 *
 * Sprint F2-T4 — displays the configured EarlyLatePolicy so the
 * operator sees the surcharge BEFORE confirming.
 */

import * as React from "react";
import {
  Button,
  Card,
  CardHeader,
  CardBody,
  Badge,
} from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useCheckOut } from "./use-check-in-out";
import { PaymentDialog } from "./payment-dialog";
import { useFolio } from "@/features/folio/hooks";
import type { UUID } from "@hotel-erp/domain-types";
import { formatCurrency } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { friendlyApiMessage } from "@/presentation/use-api-error";

interface CheckOutSheetProps {
  reservationId: string;
  folioId?: UUID;
  outstandingBalance?: string;
  currency?: string;
  /** Standard check-out hour (24h). Default 11 = 11:00 AM. */
  standardCheckoutHour?: number;
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function CheckOutSheet({
  reservationId,
  folioId,
  outstandingBalance,
  currency,
  standardCheckoutHour = 11,
  onClose,
  onSuccess,
}: CheckOutSheetProps) {
  const checkOut = useCheckOut(reservationId);
  const folioQuery = useFolio(folioId);
  const [error, setError] = React.useState<string | null>(null);

  // F2-T2 (split) — payment dialog state.
  const [paymentDialogOpen, setPaymentDialogOpen] = React.useState(false);

  // Re-compute balance from folio data when available (fallback to prop).
  const folioBalanceCents = folioQuery.data?.data?.balance_cents;
  const balanceProp = outstandingBalance !== undefined ? parseFloat(outstandingBalance) : 0;
  const balanceCents = folioBalanceCents ?? Math.round(balanceProp * 100);
  // Chantier 22 (M9-É14) — corrigé : repli sur "EUR" en dur retiré
  // (incompatible avec le marché cible Cameroun/XAF, D-027). Même
  // mécanisme que `billing-page.tsx` : `useCurrencyConversion().base`
  // (devise de base de l'établissement) en dernier recours, avant que
  // le folio n'ait chargé sa propre devise et avant même que le
  // prop `currency` ne soit fourni par l'appelant.
  const fx = useCurrencyConversion();
  const effectiveCurrency = folioQuery.data?.data?.currency ?? currency ?? fx.base;
  const hasOutstanding = balanceCents > 0;

  // F2-T4 — late check-out fee. M9 (D-071) : le supplément n'existe QUE
  // si l'opérateur saisit une quantité. Aucune dérivation automatique
  // (ni heure courante, ni heure de départ) — sans quantité saisie,
  // le backend ne calcule aucune charge.
  const [lateCheckoutHours, setLateCheckoutHours] = React.useState(0);

  const submit = React.useCallback(async () => {
    setError(null);
    try {
      await checkOut.mutateAsync({ late_checkout_hours: lateCheckoutHours });
      onSuccess?.(reservationId);
      onClose();
    } catch (err) {
      setError(friendlyApiMessage(err, "le check-out"));
    }
  }, [checkOut, reservationId, onSuccess, onClose, lateCheckoutHours]);

  return (
    <>
      <Modal title="Check-out" onClose={onClose}>
        <div className="space-y-4">
          <p className="text-sm text-ink-700">
            Confirmez le départ du client. La chambre sera signalée comme
            à nettoyer et les consommations du séjour seront facturées.
          </p>

          {/* F2-T4 — late check-out fee: operator-entered quantity (M9, D-071) */}
          <div className="rounded-md border border-amber-200 bg-amber-50 px-3 py-2">
            <p className="text-xs uppercase tracking-wider text-amber-700">
              Libération tardive
            </p>
            <p className="mt-1 text-xs text-amber-700">
              Si le client libère la chambre après l'heure prévue
              ({standardCheckoutHour}h00), indiquez le nombre d'heures
              supplémentaires à facturer. Sans indication, aucun
              supplément n'est appliqué.
            </p>
            <input
              type="number"
              min={0}
              max={48}
              value={lateCheckoutHours === 0 ? "" : lateCheckoutHours}
              placeholder="Heures supplémentaires"
              onChange={(e) =>
                setLateCheckoutHours(
                  Math.max(0, Math.min(48, Number(e.target.value) || 0)),
                )
              }
              className="mt-2 w-full rounded-md border border-amber-300 bg-white px-3 py-2 text-sm text-ink-900"
            />
          </div>

          {/* Folio summary — opens PaymentDialog instead of inline form */}
          <Card>
            <CardHeader>
              <p className="text-xs uppercase tracking-wider text-ink-500">
                Compte client
              </p>
              <p className="mt-1 font-mono text-lg tabular-nums text-ink-900">
                {formatCurrency(balanceCents / 100, effectiveCurrency)}
                {hasOutstanding ? (
                  <Badge variant="warning" className="ml-2">À régler</Badge>
                ) : (
                  <Badge variant="success" className="ml-2">Soldé</Badge>
                )}
              </p>
            </CardHeader>
            {hasOutstanding && folioId && (
              <CardBody>
                <p className="mb-3 text-xs text-ink-600">
                  Il reste un montant à régler sur le compte du client.
                  Enregistrez le paiement avant de confirmer le départ.
                </p>
                <div className="flex justify-end">
                  <Button
                    variant="primary"
                    onClick={() => setPaymentDialogOpen(true)}
                  >
                    Encaisser un paiement
                  </Button>
                </div>
              </CardBody>
            )}
          </Card>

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
              title={
                hasOutstanding
                  ? "Réglez le montant restant avant de confirmer le départ."
                  : "Confirmer le check-out"
              }
            >
              {checkOut.isPending ? "Check-out..." : "Confirmer le check-out"}
            </Button>
          </div>
        </div>
      </Modal>

      {/* F2-T2 (split) — dedicated payment modal */}
      {paymentDialogOpen && folioId && (
        <PaymentDialog
          folioId={folioId}
          reservationId={reservationId}
          onClose={() => setPaymentDialogOpen(false)}
          onPaid={() => {
            // The folio query will auto-refetch thanks to the
            // invalidation in recordFolioPayment; the sheet will
            // re-render with the updated balance.
          }}
          onFullyPaid={() => {
            // Close the payment dialog once the folio is balanced
            // so the operator can press "Confirmer le check-out".
            setPaymentDialogOpen(false);
          }}
        />
      )}
    </>
  );
}