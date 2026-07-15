"use client";

/**
 * Read hooks for Module 14 (Check-in / Check-out) + X2 (Shift + Main courante).
 *
 * Mirrors the front-desk lifecycle: opening a shift, recording main
 * courante events, looking up today's check-ins / check-outs.
 *
 * The `useCurrentShift` hook returns `null` (not undefined) when no
 * shift is open — callers can check `data === null` to render the
 * "open a shift" CTA.
 */

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type {
  CheckIn,
  CheckInWithReservation,
  CheckOut,
  MainCouranteEntry,
  Shift,
  UUID,
} from "@hotel-erp/domain-types";
import type {
  ListCheckInsArgs,
  ListShiftsArgs,
} from "@hotel-erp/api-client";

export type { ListCheckInsArgs, ListShiftsArgs };

export interface ListCheckOutsArgs {
  establishment_id?: UUID;
  reservation_id?: UUID;
  page?: number;
  per_page?: number;
}

/** Current open shift for the authenticated user, or `null`. */
export function useCurrentShift() {
  return useQuery<Shift | null, ApiError>({
    queryKey: queryKeys.shifts.current,
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.getCurrentShift();
      return res.data;
    },
    staleTime: 30_000,
  });
}

/** List shifts (filterable). The api-client returns a plain array. */
export function useShifts(params?: ListShiftsArgs) {
  return useQuery<Shift[], ApiError>({
    queryKey: ["shifts", "list", (params ?? {})] as const,
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.listShifts(params);
      return res.data;
    },
  });
}

/** Single shift detail (used in the shift history view). */
export function useShift(id: UUID | undefined) {
  return useQuery<Shift, ApiError>({
    queryKey: queryKeys.shifts.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.getShift(id as UUID);
      return res.data;
    },
    enabled: !!id,
  });
}

/** List check-ins (filterable). The api-client returns a plain array. */
export function useCheckIns(params?: ListCheckInsArgs) {
  return useQuery<CheckIn[], ApiError>({
    queryKey: queryKeys.checkIns.list(params as Record<string, unknown> | undefined),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.listCheckIns(params);
      return res.data;
    },
  });
}

/** Single check-in with the linked reservation expanded. */
export function useCheckIn(id: UUID | undefined) {
  return useQuery<CheckInWithReservation, ApiError>({
    queryKey: queryKeys.checkIns.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.getCheckIn(id as UUID);
      return res.data;
    },
    enabled: !!id,
  });
}

/** List check-outs (filterable). The api-client returns a plain array. */
export function useCheckOuts(params?: ListCheckOutsArgs) {
  return useQuery<CheckOut[], ApiError>({
    queryKey: queryKeys.checkOuts.list(params as Record<string, unknown> | undefined),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.listCheckOuts(params);
      return res.data;
    },
  });
}

/** Single check-out detail. */
export function useCheckOut(id: UUID | undefined) {
  return useQuery<CheckOut, ApiError>({
    queryKey: queryKeys.checkOuts.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.getCheckOut(id as UUID);
      return res.data;
    },
    enabled: !!id,
  });
}

/** Main courante entries recorded against a shift. */
export function useMainCourante(
  shiftId: UUID | undefined,
  params?: { requires_acknowledgement?: boolean },
) {
  return useQuery<MainCouranteEntry[], ApiError>({
    queryKey: queryKeys.mainCourante.byShift(shiftId ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.checkIn.listMainCourante(shiftId as UUID, params);
      return res.data;
    },
    enabled: !!shiftId,
  });
}