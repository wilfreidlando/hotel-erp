"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  AvailabilityQuery,
  AvailabilityResponse,
  CancelReservationInput,
  CreateGroupReservationInput,
  CreateReservationInput,
  ListReservationsArgs,
  PaginatedResult,
  Reservation,
  ReservationQuoteRequest,
  ReservationQuote,
  UpdateReservationInput,
  UUID,
} from "@hotel-erp/domain-types";

export function useReservationList(args?: ListReservationsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Reservation>>({
    queryKey: queryKeys.reservations.list(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.reservations.list(args);
    },
    enabled: !!session,
  });
}

export function useReservation(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<Reservation | null>({
    queryKey: queryKeys.reservations.detail(id ?? ""),
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.reservations.get(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useReservationAvailability(query: AvailabilityQuery | null) {
  const { session } = useSessionContext();
  return useQuery<AvailabilityResponse | null>({
    queryKey: query ? queryKeys.reservations.availability(query as unknown as Record<string, unknown>) : ["reservations", "availability", "disabled"],
    queryFn: async () => {
      if (!query) return null;
      const client = createApiClient({ session });
      const res = await client.reservations.availability(query);
      return res.data;
    },
    enabled: !!session && !!query,
  });
}

export function useReservationQuote(request: ReservationQuoteRequest | null) {
  const { session } = useSessionContext();
  return useQuery<ReservationQuote | null>({
    queryKey: request ? queryKeys.reservations.quote(request as unknown as Record<string, unknown>) : ["reservations", "quote", "disabled"],
    queryFn: async () => {
      if (!request) return null;
      const client = createApiClient({ session });
      const res = await client.reservations.quote(request);
      return res.data;
    },
    enabled: !!session && !!request,
  });
}

export function useCreateReservation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, CreateReservationInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.reservations.create(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      toast.success(`Réservation ${data.reference} créée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/** ADR-0063 — réservation de groupe : une mère + une fille par chambre demandée. */
export function useCreateGroupReservation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, CreateGroupReservationInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.reservations.createGroup(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      toast.success(`Réservation de groupe ${data.reference} créée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateReservation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, { id: string; input: UpdateReservationInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.reservations.update(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      toast.success(`Réservation ${data.reference} mise à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useConfirmReservation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.reservations.confirm(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      toast.success(`Réservation ${data.reference} confirmée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useCancelReservation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Reservation, ApiError, { id: string; input: CancelReservationInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.reservations.cancel(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      toast.success(`Réservation ${data.reference} annulée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Chantier 21 — prise de garantie (M9-11/M9-12). Contrat client
 * corrigé dans le même chantier (`ReservationsClient.takeGuarantee`,
 * `packages/api-client/src/modules/reservations.ts`) pour refléter
 * les types réellement acceptés par le serveur (CARD, DEPOSIT,
 * AGENCY — jamais un type de garantie deviné ici).
 */
export function useTakeGuarantee() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { id: string; guarantee_type: "CARD" | "DEPOSIT" | "AGENCY"; guarantee_reference?: string | null }
  >({
    mutationFn: async ({ id, guarantee_type, guarantee_reference }) => {
      const client = createApiClient({ session });
      const res = await client.reservations.takeGuarantee(id, {
        guarantee_type,
        guarantee_reference,
      });
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.detail(data.id) });
      toast.success(`Garantie enregistrée pour la réservation ${data.reference}.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Sprint M3 — Transfer a reservation to a different room (rehousing).
 * Wraps `client.reservations.transfer()`; invalidates both reservations
 * and rooms queries so the desk sees the room status change immediately.
 */
export function useTransferRoom() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Reservation,
    ApiError,
    { reservationId: string; input: { to_room_id: string; reason?: string } }
  >({
    mutationFn: async ({ reservationId, input }) => {
      if (!session) throw new Error("Non authentifié.");
      const client = createApiClient({ session });
      const res = await client.reservations.transfer(reservationId, {
        to_room_id: input.to_room_id,
        reason: input.reason ?? "",
      });
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("Réservation transférée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
