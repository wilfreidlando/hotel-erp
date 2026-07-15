"use client";

/**
 * Read hooks for X1 (Folio) — the central billing aggregate.
 *
 * Folio endpoints are not yet exposed by the backend (Phase 2). The
 * hooks below talk to `lib/api-client/folios.ts`, which transparently
 * surfaces a 501 / `FOLIO_NOT_IMPLEMENTED` error so the UI can render a
 * "coming soon" placeholder instead of crashing.
 */

import { useQuery } from "@tanstack/react-query";
import { ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { getFoliosClient, type FolioSummary } from "@/lib/api-client/folios";
import type { UUID } from "@hotel-erp/domain-types";

/** Single folio by id. */
export function useFolio(id: UUID | undefined) {
  return useQuery<FolioSummary, ApiError>({
    queryKey: queryKeys.folios.detail(id ?? ""),
    queryFn: async () => {
      const client = getFoliosClient();
      const res = await client.getFolio(id as UUID);
      return res.data;
    },
    enabled: !!id,
  });
}

/** All folios tied to a reservation (usually exactly one). */
export function useFoliosForReservation(reservationId: UUID | undefined) {
  return useQuery<FolioSummary[], ApiError>({
    queryKey: queryKeys.folios.byReservation(reservationId ?? ""),
    queryFn: async () => {
      const client = getFoliosClient();
      const res = await client.listFoliosForReservation(reservationId as UUID);
      return res.data;
    },
    enabled: !!reservationId,
  });
}