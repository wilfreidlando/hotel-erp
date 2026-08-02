"use client";

import {
  useQuery,
  keepPreviousData,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import type { ListAuditLogArgs } from "@hotel-erp/api-client";
import type { UUID } from "@hotel-erp/domain-types";

/**
 * Module 4 — Audit log hooks (Sprint 1C).
 *
 * Used by `/platform/audit-logs` (cross-tenant). Per-establishment
 * scoping is delegated server-side to the controller (ADR-0007): it
 * scopes by `X-Establishment-Id` unless the caller is a platform
 * admin. The auth client already sets that header.
 *
 * Sprint F3-T6 — added per-entity audit hooks for folio, reservation,
 * and (in the future) room / guest / payment.
 */

export const AUDIT_QUERY_KEY = ["audit", "list"] as const;

export function useAuditLogList(args?: ListAuditLogArgs) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: [...AUDIT_QUERY_KEY, args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.audit.list(args);
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

/**
 * Audit trail for a single folio (ADR-0007 append-only log filtered
 * by auditable_type='Folio'). Returns the raw entries; the UI
 * component renders them.
 */
export function useFolioAuditLog(folioId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: ["audit", "folio", folioId ?? ""],
    queryFn: async () => {
      if (!folioId) return null;
      const client = createApiClient({ session });
      return client.folios.getFolioAudit(folioId);
    },
    enabled: !!session && !!folioId,
    placeholderData: keepPreviousData,
  });
}

/**
 * Audit trail for a single reservation. Returns the raw entries.
 */
export function useReservationAuditLog(reservationId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: ["audit", "reservation", reservationId ?? ""],
    queryFn: async () => {
      if (!reservationId) return null;
      const client = createApiClient({ session });
      // ADR-0014 — every audit endpoint goes through the api-client.
      // For now we type as `any` because the audit module shape is
      // still being finalized (cf. Sprint F5-T6 backlog).
      const res = await (client.reservations as never as {
        getAudit: (id: UUID) => Promise<{ data: unknown[] }>;
      }).getAudit(reservationId);
      return res;
    },
    enabled: !!session && !!reservationId,
    placeholderData: keepPreviousData,
  });
}