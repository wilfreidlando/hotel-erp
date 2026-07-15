"use client";

/**
 * Write hooks for Module 14 (Check-in / Check-out) + X2 (Shift + Main courante).
 *
 * Cache invalidation strategy:
 *   - performCheckIn  → reservations + folios + rooms (status changed)
 *   - performCheckOut → reservation + folio + rooms
 *   - openShift / handoverShift / closeShift → shifts + main-courante
 *   - recordMainCouranteEntry → main-courante only
 */

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import type { MutationCallbacks } from "@/lib/mutation-callbacks";
import type {
  CheckIn,
  CheckOut,
  CloseShiftInput,
  HandoverShiftInput,
  MainCouranteEntry,
  OpenShiftInput,
  PerformCheckInInput,
  PerformCheckOutInput,
  RecordMainCouranteEntryInput,
  Shift,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Perform a check-in. Opens a folio, assigns the room, captures the
 * identity document, emits `CheckInCompleted`.
 */
export function usePerformCheckIn(callbacks?: MutationCallbacks<CheckIn>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CheckIn, ApiError, PerformCheckInInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.checkIn.performCheckIn(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.reservation_id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.byReservation(data.reservation_id) });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.checkIns.all });
      if (data.assigned_room_id) {
        qc.invalidateQueries({
          queryKey: queryKeys.rooms.detail(data.assigned_room_id),
        });
      }
      toast.success("Check-in effectué.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/**
 * Perform a check-out. Settles payments, closes the folio, emits
 * `CheckOutCompleted`.
 */
export function usePerformCheckOut(callbacks?: MutationCallbacks<CheckOut>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CheckOut, ApiError, PerformCheckOutInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.checkIn.performCheckOut(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.reservation_id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(data.folio_id) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.byReservation(data.reservation_id) });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.checkOuts.all });
      toast.success("Check-out effectué.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Open a new shift. Invalidates the `current` key. */
export function useOpenShift(callbacks?: MutationCallbacks<Shift>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Shift, ApiError, OpenShiftInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.checkIn.openShift(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.shifts.current });
      qc.invalidateQueries({ queryKey: queryKeys.shifts.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.shifts.all });
      toast.success("Shift ouvert.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Hand over an open shift to another user. */
export function useHandoverShift(callbacks?: MutationCallbacks<Shift>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Shift, ApiError, { id: UUID; input: HandoverShiftInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.checkIn.handoverShift(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.shifts.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.shifts.current });
      toast.success("Shift transmis.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Close the shift — counts the cash drawer, records the variance. */
export function useCloseShift(callbacks?: MutationCallbacks<Shift>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Shift, ApiError, { id: UUID; input: CloseShiftInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.checkIn.closeShift(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.shifts.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.shifts.current });
      toast.success("Shift clôturé.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Record a main courante event (arrival, complaint, incident, …). */
export function useRecordMainCourante(
  callbacks?: MutationCallbacks<MainCouranteEntry>,
) {
  const qc = useQueryClient();
  return useMutation<
    MainCouranteEntry,
    ApiError,
    { shift_id: UUID; input: RecordMainCouranteEntryInput }
  >({
    mutationFn: async ({ shift_id, input }) => {
      const client = getApiClient();
      const res = await client.checkIn.recordMainCouranteEntry(shift_id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({
        queryKey: queryKeys.mainCourante.byShift(data.shift_id),
      });
      callbacks?.onSuccess?.(data);
    },
    onError: (err) => {
      // No toast — main courante events are silent by design.
      callbacks?.onError?.(err);
    },
  });
}