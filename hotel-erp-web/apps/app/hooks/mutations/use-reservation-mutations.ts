"use client";

/**
 * Write hooks for Module 9 (Reservations) — lifecycle transitions.
 *
 * Each mutation invalidates the cache keys whose data may have changed
 * as a side-effect of the write (Vol.3 §10 — offline-first contract).
 *
 * Callbacks: the hook factory itself accepts an optional
 * `{ onSuccess, onError }`. Internal invalidations + toasts always run;
 * the user-provided callbacks run after.
 */

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import type { MutationCallbacks } from "@/lib/mutation-callbacks";
import type {
  CreateReservationInput,
  Reservation,
  UpdateReservationInput,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * `CancelReservationInput` is referenced by the api-client but not yet
 * declared in `@hotel-erp/domain-types`. Locally-defined here until the
 * domain type lands.
 */
export interface CancelReservationInput {
  reason: string;
  /** True if the no-show/cancellation fee must still be charged. */
  charge_fee?: boolean;
  /** Free-text internal note for the audit trail. */
  internal_note?: string | null;
}

/**
 * Create a reservation. Invalidates the reservation list and rooms
 * because availability changes.
 */
export function useCreateReservation(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, CreateReservationInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.reservations.create(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("Réservation créée.", `Référence ${data.reference}`);
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

export function useUpdateReservation(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: UUID; input: UpdateReservationInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.reservations.update(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      toast.success("Réservation mise à jour.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Confirm a pending reservation (triggers guarantee check). */
export function useConfirmReservation(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.reservations.confirm(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      toast.success("Réservation confirmée.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Cancel a reservation. Invalidates availability because inventory frees up. */
export function useCancelReservation(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: UUID; input: CancelReservationInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.reservations.cancel(
        id,
        input as unknown as Parameters<typeof client.reservations.cancel>[1],
      );
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: ["reservations", "availability"] });
      toast.success("Réservation annulée.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

export interface ExtendStayInput {
  new_check_out_date: string;
  reason?: string;
}

/** Extend a stay after check-in (CDC §Module 14 — prolongation). */
export function useExtendStay(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: UUID; input: ExtendStayInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.reservations.extend(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.byReservation(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      toast.success("Séjour prolongé.", `Nouvelle sortie: ${data.check_out_date}`);
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

export interface TransferRoomInput {
  to_room_id: UUID;
  reason: string;
}

/** Transfer a guest to another room mid-stay. Invalidates both rooms. */
export function useTransferRoom(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: UUID; input: TransferRoomInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.reservations.transfer(id, input);
      return res.data;
    },
    onSuccess: (data, variables) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(variables.input.to_room_id) });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("Client transféré.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

export interface TakeGuaranteeInput {
  amount: string;
  provider_reference: string;
}

/** Take a guarantee (X6). Updates the reservation.guarantee.status. */
export function useTakeGuarantee(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: UUID; input: TakeGuaranteeInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.reservations.takeGuarantee(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      toast.success("Garantie enregistrée.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}

/** Mark a reservation as no-show (releases room, applies NoShowPolicy). */
export function useMarkNoShow(callbacks?: MutationCallbacks<Reservation>) {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: UUID; reason?: string }
  >({
    mutationFn: async ({ id, reason }) => {
      const client = getApiClient();
      const res = await client.reservations.markNoShow(id, { reason });
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("No-show enregistré.");
      callbacks?.onSuccess?.(data);
    },
    onError: (err: ApiError) => {
      toast.error(err.message);
      callbacks?.onError?.(err);
    },
  });
}