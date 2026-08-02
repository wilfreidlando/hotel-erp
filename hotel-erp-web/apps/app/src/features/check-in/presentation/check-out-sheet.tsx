"use client";

/**
 * Check-out sheet (M14 — front desk). Closes the folio + moves the
 * room to VACANT_DIRTY + transitions the reservation to CHECKED_OUT.
 *
 * Sprint F2-T2 — pre-checkout payment step: if the folio balance is
 * non-zero, the sheet displays an inline payment form before
 * unlocking the "Confirmer le check-out" button. The operator
 * records payments until balance = 0, then proceeds.
 *
 * If the backend still rejects (FOLIO_NOT_BALANCED 409), the error
 * surfaces inline directing the operator to post the missing payment.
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
  EmptyState,
} from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useCheckOut } from "./use-check-in-out";
import {
  useCreatePayment,
} from "@/features/billing/presentation/use-billing";
import { useFolio, useRecordFolioPayment } from "@/features/folio/hooks";
import type { UUID } from "@hotel-erp/domain-types";
import { recordPaymentSchema } from "@/features/folio/schemas/folio.schema";

interface CheckOutSheetProps {
  reservationId: string;
  folioId?: UUID;
  outstandingBalance?: string;
  currency?: string;
  nightlyRate?: string;
  /** Standard check-out hour (24h). Default 11 = 11:00 AM. */
  standardCheckoutHour?: number;
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function CheckOutSheet({
  reservationId,
  folioId,
  outstandingBalance,
  currency = "EUR",
  nightlyRate,
  standardCheckoutHour = 11,
  onClose,
  onSuccess,
}: CheckOutSheetProps) {
  const checkOut = useCheckOut(reservationId);
  const createPayment = useCreatePayment();
  const recordFolioPayment = useRecordFolioPayment(folioId ?? "");
  const folioQuery = useFolio(folioId);
  const [error, setError] = React.useState<string | null>(null);

  // F2-T2 — payment state for the inline form
  const [paymentAmount, setPaymentAmount] = React.useState("");
  const [paymentMethod, setPaymentMethod] = React.useState<
    "CASH" | "CARD" | "BANK_TRANSFER" | "CHECK" | "VOUCHER" | "ONLINE_GATEWAY"
  >("CARD");
  const [paymentReference, setPaymentReference] = React.useState("");
  const [paymentError, setPaymentError] = React.useState<string | null>(null);

  // Re-compute balance from folio data when available (fallback to prop).
  const folioBalanceCents = folioQuery.data?.data?.balance_cents;
  const balanceProp = outstandingBalance !== undefined ? parseFloat(outstandingBalance) : 0;
  const balanceCents = folioBalanceCents ?? Math.round(balanceProp * 100);

  const hasOutstanding = balanceCents > 0;

  // F2-T4 — early/late fee preview
  const lateFeeCents = React.useMemo(() => {
    if (!nightlyRate) return 0;
    const hourlyRateCents = Math.round((parseFloat(nightlyRate) * 100) / 24);
    const currentHour = new Date().getHours();
    if (currentHour <= standardCheckoutHour) return 0;
    const hoursLate = currentHour - standardCheckoutHour;
    // Same approximation as backend EarlyLatePolicy.computeLateCheckoutFeeCents
    return hoursLate * hourlyRateCents;
  }, [nightlyRate, standardCheckoutHour]);

  const recordPayment = async () => {
    setPaymentError(null);
    const parsed = recordPaymentSchema.safeParse({
      folio_id: folioId ?? "00000000-0000-0000-0000-000000000000",
      method: paymentMethod,
      amount: parseFloat(paymentAmount || "0"),
      currency,
      provider_reference: paymentReference || undefined,
    });
    if (!parsed.success) {
      setPaymentError(parsed.error.errors[0]?.message ?? "Formulaire invalide.");
      return;
    }
    try {
      // F2-T2 — use the folio-specific payment endpoint when we have a folio id
      // (preferred, atomically updates balance_cents on the same row).
      if (folioId) {
        await recordFolioPayment.mutateAsync({
          ...parsed.data,
          amount: parsed.data.amount.toString(),
        });
      } else {
        // Fallback: post via /billing/payments with folio_id (backend
        // recordPaymentAction requires folio_id or invoice_id).
        await createPayment.mutateAsync({
          ...parsed.data,
          amount: parsed.data.amount.toString(),
          folio_id: folioId,
          kind: "SETTLEMENT",
        });
      }
      setPaymentAmount("");
      setPaymentReference("");
    } catch (e) {
      setPaymentError(e instanceof Error ? e.message : "Erreur lors du paiement.");
    }
  };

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
          VACANT_DIRTY (à nettoyer) et le folio sera soldé.
        </p>

        {/* F2-T4 — late check-out fee preview */}
        {lateFeeCents > 0 && (
          <div className="rounded-md border border-amber-200 bg-amber-50 px-3 py-2">
            <p className="text-xs uppercase tracking-wider text-amber-700">
              Supplément late check-out
            </p>
            <p className="mt-1 font-mono text-sm tabular-nums text-amber-900">
              +{(lateFeeCents / 100).toFixed(2)} {currency}
            </p>
            <p className="mt-1 text-xs text-amber-700">
              Départ après {standardCheckoutHour}h00 — facturation par heure
              selon votre EarlyLatePolicy.
            </p>
          </div>
        )}

        {/* Solde folio + paiement inline si outstanding */}
        <Card>
          <CardHeader>
            <p className="text-xs uppercase tracking-wider text-ink-500">
              Solde folio
            </p>
            <p className="mt-1 font-mono text-lg tabular-nums text-ink-900">
              {(balanceCents / 100).toFixed(2)} {currency}
              {hasOutstanding && <Badge variant="warning">À régler</Badge>}
            </p>
          </CardHeader>
          {hasOutstanding && (
            <CardBody>
              <p className="mb-3 text-xs text-ink-600">
                Encaissez les paiements restants avant le check-out.
                Le backend refusera la clôture tant que le solde n'est pas 0.
              </p>
              <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <select
                  value={paymentMethod}
                  onChange={(e) =>
                    setPaymentMethod(
                      e.target.value as typeof paymentMethod,
                    )
                  }
                  className="rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                >
                  <option value="CARD">Carte bancaire</option>
                  <option value="CASH">Espèces</option>
                  <option value="BANK_TRANSFER">Virement</option>
                  <option value="CHECK">Chèque</option>
                  <option value="VOUCHER">Bon</option>
                  <option value="ONLINE_GATEWAY">Paiement en ligne</option>
                </select>
                <input
                  type="number"
                  step="0.01"
                  min="0"
                  value={paymentAmount}
                  onChange={(e) => setPaymentAmount(e.target.value)}
                  placeholder={`Montant (max ${(balanceCents / 100).toFixed(2)})`}
                  className="rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                />
                <input
                  type="text"
                  value={paymentReference}
                  onChange={(e) => setPaymentReference(e.target.value)}
                  placeholder="Référence (optionnel)"
                  maxLength={255}
                  className="col-span-1 rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm sm:col-span-2"
                />
              </div>
              {paymentError && (
                <p className="mt-2 text-xs text-ruby-600">{paymentError}</p>
              )}
              <div className="mt-3 flex justify-end">
                <Button
                  variant="outline"
                  onClick={recordPayment}
                  disabled={
                    createPayment.isPending ||
                    recordFolioPayment.isPending ||
                    parseFloat(paymentAmount || "0") <= 0
                  }
                >
                  Enregistrer le paiement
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
                ? "Le folio n'est pas soldé — enregistrez un paiement d'abord."
                : "Confirmer le check-out"
            }
          >
            {checkOut.isPending ? "Check-out..." : "Confirmer le check-out"}
          </Button>
        </div>
      </div>
    </Modal>
  );
}