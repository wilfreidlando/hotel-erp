"use client";

/**
 * PaymentDialog — Sprint F2-T2 (split).
 *
 * Modal dédié à l'enregistrement d'un paiement sur un folio, avec :
 *   - méthodes de paiement (CASH, CARD, BANK_TRANSFER, CHECK, VOUCHER, ONLINE_GATEWAY)
 *   - montant pré-rempli avec le solde restant
 *   - référence optionnelle
 *   - liste des paiements déjà enregistrés (pour split-bill)
 *
 * Validation Zod via recordPaymentSchema. Consomme useRecordFolioPayment
 * (PowerSync offline-first) ou useCreatePayment (HTTP fallback).
 *
 * Après paiement réussi, invalide `queryKeys.folios.detail(folioId)` et
 * notifie le parent via onPaid() avec le nouveau balance.
 */

import * as React from "react";
import { z } from "zod";
import {
  Button,
  Card,
  CardHeader,
  CardBody,
  Badge,
  useToast,
} from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import {
  useCreatePayment,
} from "@/features/billing/presentation/use-billing";
import { useFolio, useRecordFolioPayment } from "@/features/folio/hooks";
import { recordPaymentSchema } from "@/features/folio/schemas/folio.schema";
import type { Payment, UUID } from "@hotel-erp/domain-types";
import { formatCurrency } from "@/presentation/formatters";

const PAYMENT_METHODS = [
  { value: "CASH", label: "Espèces" },
  { value: "CARD", label: "Carte bancaire" },
  { value: "BANK_TRANSFER", label: "Virement" },
  { value: "CHECK", label: "Chèque" },
  { value: "VOUCHER", label: "Bon" },
  { value: "ONLINE_GATEWAY", label: "Paiement en ligne" },
] as const;

type PaymentMethod = (typeof PAYMENT_METHODS)[number]["value"];

interface Props {
  folioId: UUID;
  reservationId?: UUID;
  onClose: () => void;
  /** Called after a successful payment with the new balance (cents). */
  onPaid?: (newBalanceCents: number) => void;
  /** Called when balance reaches 0 so the caller can unblock the next step. */
  onFullyPaid?: () => void;
}

export function PaymentDialog({ folioId, reservationId, onClose, onPaid, onFullyPaid }: Props) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const folioQuery = useFolio(folioId);
  const recordFolioPayment = useRecordFolioPayment(folioId);
  const createPayment = useCreatePayment();
  const toast = useToast();

  // F2-T2 — list of existing payments on this folio (split-bill view).
  const paymentsQuery = useQuery({
    queryKey: ["billing", "payments", { folio_id: folioId }],
    queryFn: async () => {
      if (!session) return { data: [] as Payment[] };
      const client = createApiClient({ session });
      return client.billing.listPayments({ folio_id: folioId, per_page: 50 });
    },
    enabled: !!session,
  });

  // Local form state.
  const [method, setMethod] = React.useState<PaymentMethod>("CARD");
  const [amount, setAmount] = React.useState("");
  const [reference, setReference] = React.useState("");
  const [error, setError] = React.useState<string | null>(null);

  const folio = folioQuery.data?.data;
  const balanceCents = folio?.balance_cents ?? 0;
  const currency = folio?.currency ?? "EUR";
  const previousPayments = paymentsQuery.data?.data ?? [];

  // Pre-fill the amount when the folio first loads.
  React.useEffect(() => {
    if (folio && !amount && balanceCents > 0) {
      setAmount((balanceCents / 100).toFixed(2));
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [folio?.id, balanceCents]);

  const recordedTotal = previousPayments.reduce(
    (sum, p) => sum + Number(p.amount ?? 0),
    0,
  );
  const recordedTotalCents = Math.round(recordedTotal * 100);
  const remainingAfterRecorded = balanceCents - recordedTotalCents;

  const submit = async (ev: React.FormEvent) => {
    ev.preventDefault();
    setError(null);
    const parsed = recordPaymentSchema.safeParse({
      folio_id: folioId,
      method,
      amount: parseFloat(amount || "0"),
      currency,
      provider_reference: reference || undefined,
    });
    if (!parsed.success) {
      setError(parsed.error.errors[0]?.message ?? "Formulaire invalide.");
      return;
    }

    try {
      // F2-T2 — preferred path is the folio-specific endpoint
      // (atomically updates balance_cents on the same row).
      let newBalanceCents = 0;
      if (folio) {
        const res = await recordFolioPayment.mutateAsync({
          ...parsed.data,
          amount: parsed.data.amount.toString(),
        });
        newBalanceCents = res.balance_cents;
      } else {
        // Fallback: post via /billing/payments with folio_id.
        await createPayment.mutateAsync({
          ...parsed.data,
          amount: parsed.data.amount.toString(),
          folio_id: folioId,
          kind: "SETTLEMENT",
        });
        // Re-fetch to get the updated balance.
        const refetched = await qc.fetchQuery({
          queryKey: queryKeys.folios.detail(folioId),
        });
        newBalanceCents = (refetched as { data?: { balance_cents?: number } })?.data?.balance_cents ?? 0;
      }

      onPaid?.(newBalanceCents);
      toast.success(
        newBalanceCents === 0
          ? "Folio soldé. Vous pouvez procéder au check-out."
          : `Paiement enregistré. Solde restant : ${formatCurrency(newBalanceCents / 100, currency)}`,
      );
      setAmount("0");
      setReference("");

      if (newBalanceCents <= 0) {
        onFullyPaid?.();
      }
    } catch (e) {
      setError(e instanceof Error ? e.message : "Erreur lors du paiement.");
    }
  };

  return (
    <Modal title="Encaisser un paiement" onClose={onClose}>
      <form onSubmit={submit} className="space-y-4">
        <Card>
          <CardHeader>
            <p className="text-xs uppercase tracking-wider text-ink-500">
              Solde folio
            </p>
            <p className="mt-1 font-mono text-2xl tabular-nums text-ink-900">
              {formatCurrency(balanceCents / 100, currency)}
              {balanceCents === 0 ? (
                <Badge variant="success" className="ml-2">
                  Soldé
                </Badge>
              ) : (
                <Badge variant="warning" className="ml-2">
                  À régler
                </Badge>
              )}
            </p>
            {previousPayments.length > 0 && (
              <p className="mt-1 text-xs text-ink-500">
                {previousPayments.length} paiement(s) déjà enregistré(s)
                pour un total de{" "}
                {formatCurrency(recordedTotal, currency)}.
              </p>
            )}
          </CardHeader>
          <CardBody className="space-y-3">
            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
              <label className="block">
                <span className="text-xs uppercase tracking-wider text-ink-500">
                  Méthode
                </span>
                <select
                  value={method}
                  onChange={(e) => setMethod(e.target.value as PaymentMethod)}
                  className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                >
                  {PAYMENT_METHODS.map((m) => (
                    <option key={m.value} value={m.value}>
                      {m.label}
                    </option>
                  ))}
                </select>
              </label>
              <label className="block">
                <span className="text-xs uppercase tracking-wider text-ink-500">
                  Montant
                </span>
                <input
                  type="number"
                  step="0.01"
                  min="0"
                  max={balanceCents / 100}
                  value={amount}
                  onChange={(e) => setAmount(e.target.value)}
                  placeholder="0.00"
                  className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                  required
                />
              </label>
              <label className="block sm:col-span-2">
                <span className="text-xs uppercase tracking-wider text-ink-500">
                  Référence (optionnel)
                </span>
                <input
                  type="text"
                  value={reference}
                  onChange={(e) => setReference(e.target.value)}
                  placeholder="Ex: numéro d'autorisation CB, n° de chèque..."
                  maxLength={255}
                  className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                />
              </label>
            </div>
            {error && (
              <p className="text-xs text-ruby-600 bg-ruby-50 border border-ruby-200 rounded-md px-3 py-2">
                {error}
              </p>
            )}
          </CardBody>
        </Card>

        {/* F2-T2 — split-bill: existing payments */}
        {previousPayments.length > 0 && (
          <Card>
            <CardHeader>
              <h4 className="text-sm font-medium">
                Paiements déjà enregistrés ({previousPayments.length})
              </h4>
            </CardHeader>
            <CardBody className="p-0">
              <ul className="divide-y divide-ink-100">
                {previousPayments.map((p) => (
                  <li
                    key={p.id}
                    className="flex items-center justify-between px-3 py-2 text-sm"
                  >
                    <div className="flex items-center gap-2">
                      <Badge variant="info">{p.method}</Badge>
                      <span className="text-xs text-ink-500">
                        {new Date(p.received_at).toLocaleString("fr-FR")}
                      </span>
                      {p.provider_reference && (
                        <span className="text-xs text-ink-400">
                          ({p.provider_reference})
                        </span>
                      )}
                    </div>
                    <span className="font-mono text-xs tabular-nums text-ink-700">
                      {formatCurrency(Number(p.amount), p.currency)}
                    </span>
                  </li>
                ))}
              </ul>
            </CardBody>
          </Card>
        )}

        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            disabled={
              recordFolioPayment.isPending ||
              createPayment.isPending ||
              balanceCents === 0 ||
              parseFloat(amount || "0") <= 0
            }
          >
            {recordFolioPayment.isPending || createPayment.isPending
              ? "Enregistrement..."
              : balanceCents === 0
                ? "Folio soldé"
                : `Encaisser ${formatCurrency(parseFloat(amount || "0"), currency)}`}
          </Button>
        </div>
      </form>
    </Modal>
  );
}