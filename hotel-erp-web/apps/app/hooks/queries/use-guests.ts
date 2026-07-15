"use client";

/**
 * Read hooks for Module 24 (Guest / CDP).
 *
 * Currently used only for the dedupe lookup during reservation
 * creation. Future hooks (preferences, blacklist, history) will land
 * here as the CDP UI grows.
 */

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { Guest, GuestMatch, UUID } from "@hotel-erp/domain-types";

export interface GuestSearchQuery {
  email?: string;
  phone?: string;
  last_name?: string;
  establishment_id?: UUID;
}

/**
 * Guest dedupe search (Vol.1 §Module 24).
 * Triggered lazily when the form has at least one of email/phone/last_name.
 */
export function useGuestSearch(query: GuestSearchQuery) {
  return useQuery<GuestMatch[], ApiError>({
    queryKey: queryKeys.guests.search(query as Record<string, unknown>),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.searchGuests(query);
      return res.data;
    },
    enabled: !!(query.email || query.phone || query.last_name),
    staleTime: 60_000,
  });
}

/** Single guest detail (profile view). */
export function useGuest(id: UUID | undefined) {
  return useQuery<Guest, ApiError>({
    queryKey: queryKeys.guests.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.reservations.getGuest(id as UUID);
      return res.data;
    },
    enabled: !!id,
  });
}