"use client";

import {
  useQuery,
  keepPreviousData,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import type { ListAuditLogArgs } from "@hotel-erp/api-client";

/**
 * Module 4 — Audit log hooks (Sprint 1C).
 *
 * Used by `/platform/audit-logs` (cross-tenant). Per-establishment
 * scoping is delegated server-side to the controller (ADR-0007): it
 * scopes by `X-Establishment-Id` unless the caller is a platform
 * admin. The auth client already sets that header.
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
