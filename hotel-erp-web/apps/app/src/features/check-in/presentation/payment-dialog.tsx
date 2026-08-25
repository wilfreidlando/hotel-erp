"use client";

/**
 * PaymentDialog — Sprint F2-T2 (split) + F5-T1 (Zod) + fix réutilisabilité.
 *
 * Modal dédié à l'enregistrement d'un paiement sur un folio, avec :
 *   - méthodes de paiement FILTRÉES depuis la configuration du tenant
 *     (`usePaymentMethods()` — is_active=true, triées par display_order).
 *     AVANT cette version, les méthodes étaient hardcodées (CASH/CARD/etc.)
 *     ce qui contredisait la promesse de réutilisabilité : un hôtel qui
 *     désactive "cheque" dans /configuration/payment-methods voyait
 *     toujours "cheque" dans le PaymentDialog.
 *   - montant pré-rempli avec le solde restant
 *   - référence optionnelle
 *   - liste des paiements déjà enregistrés (split-bill)
 *
 * Si aucune méthode configurée n'est active, on tombe sur un fallback
 * avec les 6 methodes par defaut + un warning toast informant l'operateur
 * qu'il doit configurer ses moyens de paiement dans /configuration.
 *
 * Validation Zod via react-hook-form + zodResolver (Sprint F5-T1).
 * Consomme useRecordFolioPayment (PowerSync offline-first) ou
 * useCreatePayment (HTTP fallback).
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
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
import { useQueryClient, useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import {
  useCreatePayment,
} from "@/features/billing/presentation/use-billing";
import { useFolio, useRecordFolioPayment } from "@/features/folio/hooks";
import { usePaymentMethods } from "@/features/configuration/hooks";
import { recordPaymentSchema } from "@/features/folio/schemas/folio.schema";
import type { Payment, PaymentMethodType, UUID } from "@hotel-erp/domain-types";
import { formatCurrency, getCurrencyStep } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { PAYMENT_MODE_LABEL } from "@/presentation/status/status-registry";

/**
 * Fallback list used when the tenant has not yet configured any active
 * payment method. We keep this list conservative (the 6 baseline
 * methods) so the operator can still record a payment in an emergency.
 *
 * The values match the SCREAMING_SNAKE_CASE wire format expected by
 * the backend (CreatePaymentInput).
 */
const FALLBACK_METHODS: ReadonlyArray<{
  type: PaymentMethodType;
  label: string;
}> = [
  { type: "CASH", label: "Espèces" },
  { type: "CARD", label: "Carte bancaire" },
  { type: "BANK_TRANSFER", label: "Virement" },
  { type: "CHECK", label: "Chèque" },
  { type: "VOUCHER", label: "Bon" },
  { type: "OTHER", label: "Autre" },
];

type PaymentFormValues = z.infer<typeof recordPaymentSchema>;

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
  const paymentMethodsQuery = usePaymentMethods();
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

  // Chantier 22 (M9-É14) — corrigé : repli sur "EUR" en dur retiré
  // (incompatible avec le marché cible Cameroun/XAF, D-027). Même
  // mécanisme de résolution de la devise de référence que
  // `billing-page.tsx` — `useCurrencyConversion().base`, la devise de
  // base configurée pour l'établissement — utilisé uniquement en
  // dernier recours, avant que le folio n'ait chargé sa propre devise.
  const fx = useCurrencyConversion();
  const folio = folioQuery.data?.data;
  const balanceCents = folio?.balance_cents ?? 0;
  const currency = folio?.currency ?? fx.base;
  const previousPayments = paymentsQuery.data?.data ?? [];

  // F2-T2 + fix réutilisabilité — derive the available payment
  // methods from the tenant's PaymentMethod configuration (is_active=true,
  // sorted by display_order). Falls back to the hardcoded list when
  // the tenant hasn't configured anything yet.
  // Chantier 29 — M6-É9 : la table `payment_methods` réelle ne porte
  // aucune colonne classant un moyen configuré dans l'énumération
  // fermée d'encaissement (CASH/CARD/…) — `m.type` reste donc absent
  // tant que cette liaison M6↔M14/M30 n'est pas tranchée. On ignore
  // les entrées sans classification connue plutôt que d'envoyer une
  // méthode `undefined` au serveur.
  const configuredMethods = (paymentMethodsQuery.data ?? [])
    .filter((m) => m.is_active && m.type)
    .sort((a, b) => (a.display_order ?? 0) - (b.display_order ?? 0));

  const availableMethods =
    configuredMethods.length > 0
      ? configuredMethods.map((m) => ({
          type: m.type as PaymentMethodType,
          label: m.name,
        }))
      : FALLBACK_METHODS;

  // F5-T1 — react-hook-form + zodResolver.
  const {
    register,
    handleSubmit,
    setValue,
    watch,
    formState: { errors, isSubmitting, isValid },
  } = useForm<PaymentFormValues>({
    resolver: zodResolver(recordPaymentSchema),
    defaultValues: {
      folio_id: folioId,
      method: "CASH" as const,
      amount: 0,
      currency,
      provider_reference: undefined,
    },
    mode: "onChange",
  });

  const method = watch("method");
  const amount = watch("amount");

  // Pre-fill the amount with the remaining balance when the folio loads.
  React.useEffect(() => {
    if (folio && balanceCents > 0) {
      setValue("amount", balanceCents / 100, { shouldValidate: true });
      setValue("currency", currency, { shouldValidate: false });
      setValue("folio_id", folioId, { shouldValidate: false });
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [folio?.id, balanceCents]);

  // If the tenant just configured their first payment method,
  // we want the form to switch to it. Conversely, if the operator
  // manually picked "CARD" and the tenant disabled CARD, the next
  // re-render will fall back to whatever is available.
  React.useEffect(() => {
    const first = availableMethods[0];
    if (
      availableMethods.length > 0 &&
      first &&
      !availableMethods.some((m) => m.type === method)
    ) {
      setValue("method", first.type as never);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [paymentMethodsQuery.dataUpdatedAt]);

  const recordedTotal = previousPayments.reduce(
    (sum, p) => sum + Number(p.amount ?? 0),
    0,
  );

  const onSubmit = handleSubmit(async (values) => {
    try {
      let newBalanceCents = 0;
      if (folio) {
        const res = await recordFolioPayment.mutateAsync({
          ...values,
          amount: String(values.amount),
          payment_method_code: values.method,
        });
        newBalanceCents = res.balance_cents;
      } else {
        await createPayment.mutateAsync({
          establishment_id: ((folio as { establishment_id?: string } | undefined)?.establishment_id) ?? "",
          method: values.method as never,
          amount: String(values.amount),
          currency: values.currency,
          folio_id: folioId,
          provider_reference: values.provider_reference ?? null,
        });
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

      if (newBalanceCents <= 0) {
        onFullyPaid?.();
      }
    } catch (e) {
      toast.error(friendlyApiMessage(e, "le paiement"));
    }
  });

  const showConfigWarning =
    paymentMethodsQuery.isSuccess && configuredMethods.length === 0;

  return (
    <Modal title="Encaisser un paiement" onClose={onClose}>
      <form onSubmit={onSubmit} className="space-y-4">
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
                pour un total de {formatCurrency(recordedTotal, currency)}.
              </p>
            )}
          </CardHeader>
          <CardBody className="space-y-3">
            {/* F2-T2 fix — methods come from tenant config */}
            <label className="block">
              <span className="flex items-center justify-between">
                <span className="text-xs uppercase tracking-wider text-ink-500">
                  Méthode
                </span>
                {configuredMethods.length === 0 && !paymentMethodsQuery.isLoading && (
                  <a
                    href="/configuration?tab=payments"
                    className="text-xs text-sky-600 hover:underline"
                  >
                    Configurer →
                  </a>
                )}
              </span>
              <select
                {...register("method")}
                className={`mt-1 w-full rounded-md border bg-canvas px-3 py-2 text-sm ${
                  errors.method ? "border-ruby-300" : "border-ink-200"
                }`}
              >
                {availableMethods.map((m) => (
                  <option key={m.type} value={m.type}>
                    {m.label}
                  </option>
                ))}
              </select>
              {showConfigWarning && (
                <p className="mt-1 text-xs text-amber-700">
                  Aucune méthode de paiement configurée pour cet
                  établissement — affichage des méthodes par défaut.
                </p>
              )}
              {errors.method && (
                <p className="mt-1 text-xs text-ruby-600">
                  {errors.method.message}
                </p>
              )}
            </label>

            <label className="block">
              <span className="text-xs uppercase tracking-wider text-ink-500">
                Montant
              </span>
              <input
                type="number"
                step={getCurrencyStep(currency)}
                min="0"
                max={balanceCents / 100}
                {...register("amount", { valueAsNumber: true })}
                className={`mt-1 w-full rounded-md border bg-canvas px-3 py-2 text-sm ${
                  errors.amount ? "border-ruby-300" : "border-ink-200"
                }`}
                placeholder="0.00"
              />
              {errors.amount && (
                <p className="mt-1 text-xs text-ruby-600">
                  {errors.amount.message}
                </p>
              )}
            </label>

            <label className="block">
              <span className="text-xs uppercase tracking-wider text-ink-500">
                Référence (optionnel)
              </span>
              <input
                type="text"
                {...register("provider_reference")}
                placeholder="Ex: numéro d'autorisation CB, n° de chèque..."
                maxLength={255}
                className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
              />
            </label>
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
                      <Badge variant="info">
                        {PAYMENT_MODE_LABEL[p.method as keyof typeof PAYMENT_MODE_LABEL] ??
                          p.method}
                      </Badge>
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
          <Button type="button" variant="outline" onClick={onClose} disabled={isSubmitting}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            disabled={isSubmitting || !isValid || balanceCents === 0 || (amount ?? 0) <= 0}
          >
            {isSubmitting
              ? "Enregistrement..."
              : balanceCents === 0
                ? "Folio soldé"
                : `Encaisser ${formatCurrency(amount ?? 0, currency)}`}
          </Button>
        </div>
      </form>
    </Modal>
  );
}