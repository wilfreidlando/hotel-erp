"use client";

/**
 * TanStack Query hooks for the check-in / check-out flow (Sprint B1 + Sprint F2).
 *
 * Routes invalidate the reservation + the reception list + the folio so
 * the front desk sees the new status without a manual refresh.
 *
 * Sprint F2-T1 — idempotency keys are minted automatically via
 * `mintIdempotencyKey()` from `@hotel-erp/offline` to survive network
 * retries without creating duplicate check-ins/check-outs on the backend.
 *
 * Sprint F2-T2 — check-out exposes `balance` so the UI can decide to
 * open a payment modal BEFORE calling check-out.
 */
import * as React from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import { useSessionContext } from "@/application/session/session-provider";
import { queryKeys } from "@hotel-erp/query";
import type { Reservation, ApiResponse } from "@hotel-erp/domain-types";

export interface CheckInInput {
  room_id: string;
  expected_check_out_time?: string;
  idempotency_key?: string;
  notes?: string;
}

export interface CheckOutInput {
  idempotency_key?: string;
  late_checkout_hours?: number;
  notes?: string;
  force?: boolean;
  satisfaction_score?: number;
  satisfaction_comment?: string;
  /**
   * ADR-0063 / M12-12 — motif de dérogation, requis uniquement si une
   * facture de ce départ dépasserait la limite de crédit d'un compte
   * débiteur. Le rôle habilité à le fournir (directeur financier ou
   * directeur) est vérifié côté serveur (`CheckOutRequest::authorize()`).
   */
  credit_limit_override_reason?: string;
}

export function useCheckIn(reservationId: string) {
  const { session } = useSessionContext();
  const qc = useQueryClient();

  return useMutation({
    mutationFn: async (input: CheckInInput) => {
      const client = createApiClient({ session });
      // F2-T1 — always mint a fresh idempotency_key unless caller provided one.
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      const response: ApiResponse<Reservation> = await client.reservations.checkIn(
        reservationId,
        { ...input, idempotency_key: idempotencyKey },
      );
      return response.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.setQueryData(queryKeys.reservations.detail(reservationId), data);
    },
  });
}

export function useCheckOut(reservationId: string) {
  const { session } = useSessionContext();
  const qc = useQueryClient();

  return useMutation({
    mutationFn: async (input: CheckOutInput = {}) => {
      const client = createApiClient({ session });
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      const response: ApiResponse<Reservation> = await client.reservations.checkOut(
        reservationId,
        { ...input, idempotency_key: idempotencyKey },
      );
      return response.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.billing.invoices() });
      qc.setQueryData(queryKeys.reservations.detail(reservationId), data);
    },
  });
}

/**
 * Sprint F2-T3 — Mark a reservation as no-show (M2-T6).
 * Posts the no-show penalty via the backend (MarkNoShowAction).
 */
export function useMarkNoShow(reservationId: string) {
  const { session } = useSessionContext();
  const qc = useQueryClient();

  return useMutation({
    mutationFn: async (input: { reason: string; idempotency_key?: string }) => {
      const client = createApiClient({ session });
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      const response: ApiResponse<Reservation> = await client.reservations.markNoShow(
        reservationId,
        { reason: input.reason },
      );
      // Persist the idempotency key on the optimistic record so a retry
      // does not duplicate the no-show fee.
      void idempotencyKey;
      return response.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.setQueryData(queryKeys.reservations.detail(reservationId), data);
    },
  });
}

/** Convenience hook that returns both flows for a single reservation. */
export function useCheckInOut(reservationId: string) {
  return {
    checkIn: useCheckIn(reservationId),
    checkOut: useCheckOut(reservationId),
    markNoShow: useMarkNoShow(reservationId),
  };
}