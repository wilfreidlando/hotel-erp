"use client";

/**
 * Write hooks for X1 (Folio).
 *
 * Two operations today:
 *   - addFolioLine       → used by POS, minibar, room service, spa, …
 *   - recordPayment      → cash, card, bank transfer
 *
 * Both invalidate the folio detail + reservation-scoped list so any
 * other open view (cashier, concierge) sees the new balance.
 */

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import type { MutationCallbacks } from "@/lib/mutation-callbacks";
import {
  getFoliosClient,
  type AddFolioLineInput,
  type RecordPaymentInput,
} from "@/lib/api-client/folios";
import type { UUID } from "@hotel-erp/domain-types";

/**
 * Post a charge against a folio. Returns the new line id.
 * `folio_id` is carried separately so we can invalidate the right key.
 */
export function useAddFolioLine(callbacks?: MutationCallbacks<{ id: UUID }>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    { id: UUID },
    ApiError,
    { folio_id: UUID; reservation_id: UUID; input: AddFolioLineInput }
  >({
    mutationFn: async ({ folio_id, input }) => {
      const client = getFoliosClient();
      const res = await client.addFolioLine(folio_id, input);
      return res.data;
    },
    onSuccess: (data, variables) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(variables.folio_id) });
      qc.invalidateQueries({
        queryKey: queryKeys.folios.byReservation(variables.reservation_id),
      });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      toast.success("Ligne ajoutée au folio.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/**
 * Record a payment against a folio. Settles the balance and emits
 * `PaymentReceived`.
 */
export function useRecordPayment(callbacks?: MutationCallbacks<{ id: UUID }>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    { id: UUID },
    ApiError,
    { input: RecordPaymentInput; reservation_id: UUID }
  >({
    mutationFn: async ({ input }) => {
      const client = getFoliosClient();
      const res = await client.recordPayment(input);
      return res.data;
    },
    onSuccess: (data, variables) => {
      qc.invalidateQueries({
        queryKey: queryKeys.folios.detail(variables.input.folio_id),
      });
      qc.invalidateQueries({
        queryKey: queryKeys.folios.byReservation(variables.reservation_id),
      });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({
        queryKey: queryKeys.reservations.detail(variables.reservation_id),
      });
      toast.success("Paiement enregistré.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}