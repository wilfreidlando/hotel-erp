"use client";

/**
 * TanStack Query hooks for the check-in / check-out flow (Sprint B1).
 *
 * Routes invalidate the reservation + the reception list so the
 * front desk sees the new status without a manual refresh.
 */
import * as React from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { queryKeys } from "@hotel-erp/query";
import type { Reservation, ApiResponse } from "@hotel-erp/domain-types";

export function useCheckIn(reservationId: string) {
  const { session } = useSessionContext();
  const qc = useQueryClient();

  return useMutation({
    mutationFn: async (input: { room_id: string; idempotency_key?: string }) => {
      const client = createApiClient({ session });
      const response: ApiResponse<Reservation> = await client.reservations.checkIn(
        reservationId,
        input,
      );
      return response.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.setQueryData(queryKeys.reservations.detail(reservationId), data);
    },
  });
}

export function useCheckOut(reservationId: string) {
  const { session } = useSessionContext();
  const qc = useQueryClient();

  return useMutation({
    mutationFn: async (input: { idempotency_key?: string } = {}) => {
      const client = createApiClient({ session });
      const response: ApiResponse<Reservation> = await client.reservations.checkOut(
        reservationId,
        input,
      );
      return response.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.setQueryData(queryKeys.reservations.detail(reservationId), data);
    },
  });
}

/** Convenience hook that returns both flows for a single reservation. */
export function useCheckInOut(reservationId: string) {
  return {
    checkIn: useCheckIn(reservationId),
    checkOut: useCheckOut(reservationId),
  };
}
