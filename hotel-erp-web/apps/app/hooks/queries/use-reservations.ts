"use client";

/**
 * Read hooks for Module 9 (Reservations) and Module 8 (Tarification — quote).
 *
 * Modeled on `hooks/queries/use-rooms.ts`. Each hook wraps a single
 * `useQuery` call against the shared api-client singleton and uses the
 * centralised cache keys from `lib/query-client.ts`.
 *
 * The quote hook accepts an `{ enabled }` flag so a form can defer the
 * pricing call until the user has typed enough to make it meaningful
 * (no need to quote on every keystroke).
 */

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type {
  AvailabilityQuery,
  AvailabilityResponse,
  ListReservationsArgs,
  PaginatedResult,
  Quote,
  QuoteRequest,
  Reservation,
  UUID,
} from "@hotel-erp/domain-types";

export type { ListReservationsArgs, AvailabilityQuery, QuoteRequest };

export interface UseReservationsParams extends ListReservationsArgs {}

/** Paginated list of reservations — driven by `?status=&check_in_from=&…`. */
export function useReservations(params?: UseReservationsParams) {
  return useQuery<PaginatedResult<Reservation>, ApiError>({
    queryKey: queryKeys.reservations.list(params as Record<string, unknown> | undefined),
    queryFn: async () => {
      const client = getApiClient();
      return client.reservations.list(params);
    },
  });
}

/** Single reservation by id. Skipped when `id` is undefined. */
export function useReservation(id: UUID | undefined) {
  return useQuery<Reservation, ApiError>({
    queryKey: queryKeys.reservations.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.get(id as UUID);
      return res.data;
    },
    enabled: !!id,
  });
}

/** Reservation looked up by its public reference (booking confirmation number). */
export function useReservationByReference(reference: string | undefined) {
  return useQuery<Reservation, ApiError>({
    queryKey: queryKeys.reservations.byReference(reference ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.getByReference(reference as string);
      return res.data;
    },
    enabled: !!reference,
  });
}

/** Best-available-rate lookup (Vol.1 §Module 9 — availability search). */
export function useAvailability(query: AvailabilityQuery | undefined) {
  return useQuery<AvailabilityResponse, ApiError>({
    queryKey: queryKeys.reservations.availability(
      (query ?? {}) as Record<string, unknown>,
    ),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.availability(query as AvailabilityQuery);
      return res.data;
    },
    enabled:
      !!query &&
      !!query.establishment_id &&
      !!query.check_in_date &&
      !!query.check_out_date,
  });
}

export interface UseQuoteOptions {
  enabled?: boolean;
}

/**
 * Server-side pricing engine (Module 8). Returns a `Quote` with the
 * line-by-line breakdown + cancellation policy snapshot.
 *
 * Use `{ enabled: false }` until the form has all required fields, then
 * flip it to `true` to trigger the request.
 */
export function useQuote(request: QuoteRequest | undefined, options?: UseQuoteOptions) {
  return useQuery<Quote, ApiError>({
    queryKey: queryKeys.reservations.quote((request ?? {}) as Record<string, unknown>),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.quote(request as QuoteRequest);
      return res.data;
    },
    enabled:
      options?.enabled !== false &&
      !!request &&
      !!request.establishment_id &&
      !!request.check_in_date &&
      !!request.check_out_date &&
      request.adults > 0,
  });
}

/** Reservation-level audit trail — all domain events that touched the reservation. */
export function useReservationAudit(id: UUID | undefined) {
  return useQuery<Array<Record<string, unknown>>, ApiError>({
    queryKey: queryKeys.reservations.audit(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.getAudit({
        reservation_id: id as UUID,
      });
      return res.data;
    },
    enabled: !!id,
  });
}