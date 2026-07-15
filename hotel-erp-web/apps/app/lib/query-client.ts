/**
 * TanStack Query client factory.
 *
 * Default config:
 * - staleTime 30s: refetch on focus is opt-in (we already set refetchOnWindowFocus=false)
 * - retry 1: API errors should surface to the user, not retry forever
 * - structuralSharing: deep-compare cached values to avoid spurious re-renders
 *
 * Hooks may override per query via `staleTime` and `gcTime`.
 */

import { QueryClient } from "@tanstack/react-query";
import { ApiError } from "./api-client";

export function makeQueryClient(): QueryClient {
  return new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 30_000,
        gcTime: 5 * 60_000,
        retry: (failureCount, error) => {
          // Don't retry on 4xx — those are client errors that won't fix themselves
          if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
            return false;
          }
          return failureCount < 1;
        },
        refetchOnWindowFocus: false,
        structuralSharing: true,
      },
      mutations: {
        retry: false,
      },
    },
  });
}

/** Query keys — centralized to keep cache invalidations consistent. */
export const queryKeys = {
  auth: {
    me: ["auth", "me"] as const,
  },
  groups: {
    all: ["groups"] as const,
    list: (params?: { status?: string }) => ["groups", "list", params ?? {}] as const,
    detail: (id: string) => ["groups", "detail", id] as const,
  },
  brands: {
    all: ["brands"] as const,
    list: (params?: { group_id?: string }) => ["brands", "list", params ?? {}] as const,
    detail: (id: string) => ["brands", "detail", id] as const,
  },
  establishments: {
    all: ["establishments"] as const,
    list: (params?: Record<string, unknown>) => ["establishments", "list", params ?? {}] as const,
    detail: (id: string) => ["establishments", "detail", id] as const,
  },
  departments: {
    all: ["departments"] as const,
    list: (params?: { establishment_id?: string }) =>
      ["departments", "list", params ?? {}] as const,
    detail: (id: string) => ["departments", "detail", id] as const,
  },
  terminals: {
    all: ["terminals"] as const,
    list: (params?: { establishment_id?: string; status?: string }) =>
      ["terminals", "list", params ?? {}] as const,
    detail: (id: string) => ["terminals", "detail", id] as const,
  },
  rooms: {
    all: ["rooms"] as const,
    list: (params?: Record<string, unknown>) => ["rooms", "list", params ?? {}] as const,
    detail: (id: string) => ["rooms", "detail", id] as const,
    rack: (params: { establishment_id: string; date?: string; floor?: number }) =>
      ["rooms", "rack", params] as const,
  },
  roomCategories: {
    all: ["room-categories"] as const,
    list: (params?: { establishment_id?: string }) =>
      ["room-categories", "list", params ?? {}] as const,
    detail: (id: string) => ["room-categories", "detail", id] as const,
  },
  policies: {
    all: ["configuration", "policies"] as const,
    list: (type: string) => ["configuration", "policies", "list", type] as const,
    detail: (type: string, id: string) => ["configuration", "policies", "detail", type, id] as const,
  },
  documentSequences: {
    all: ["configuration", "document-sequences"] as const,
    list: (params?: { establishment_id?: string }) =>
      ["configuration", "document-sequences", "list", params ?? {}] as const,
    detail: (id: string) => ["configuration", "document-sequences", "detail", id] as const,
  },
  paymentMethods: {
    all: ["configuration", "payment-methods"] as const,
    list: (params?: { establishment_id?: string }) =>
      ["configuration", "payment-methods", "list", params ?? {}] as const,
  },
  subscription: {
    all: ["subscription"] as const,
    plans: () => ["subscription", "plans"] as const,
    current: () => ["subscription", "current"] as const,
  },
  reservations: {
    all: ["reservations"] as const,
    list: (params?: Record<string, unknown>) => ["reservations", "list", params ?? {}] as const,
    detail: (id: string) => ["reservations", "detail", id] as const,
    byReference: (reference: string) =>
      ["reservations", "reference", reference] as const,
    availability: (query: Record<string, unknown>) =>
      ["reservations", "availability", query] as const,
    quote: (request: Record<string, unknown>) =>
      ["reservations", "quote", request] as const,
    audit: (id: string) => ["reservations", "audit", id] as const,
  },
  shifts: {
    all: ["shifts"] as const,
    current: ["shifts", "current"] as const,
    detail: (id: string) => ["shifts", "detail", id] as const,
  },
  checkIns: {
    all: ["check-ins"] as const,
    list: (params?: Record<string, unknown>) =>
      ["check-ins", "list", params ?? {}] as const,
    detail: (id: string) => ["check-ins", "detail", id] as const,
  },
  checkOuts: {
    all: ["check-outs"] as const,
    list: (params?: Record<string, unknown>) =>
      ["check-outs", "list", params ?? {}] as const,
    detail: (id: string) => ["check-outs", "detail", id] as const,
  },
  mainCourante: {
    byShift: (shiftId: string) => ["main-courante", shiftId] as const,
  },
  guests: {
    search: (query: Record<string, unknown>) => ["guests", "search", query] as const,
    detail: (id: string) => ["guests", "detail", id] as const,
  },
  folios: {
    all: ["folios"] as const,
    detail: (id: string) => ["folios", "detail", id] as const,
    byReservation: (reservationId: string) =>
      ["folios", "reservation", reservationId] as const,
  },
} as const;
