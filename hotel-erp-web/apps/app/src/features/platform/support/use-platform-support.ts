"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  PaginatedResult,
  ReplySupportTicketInput,
  SupportTicket,
  SupportTicketStatus,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Vendor-side support hooks (Sprint 6B-3) — cross-tenant.
 *
 * Hits `/api/v1/platform/support/*` (gated by
 * `vendor:super_admin,support,engineering`). The vendor team
 * can see every ticket across every tenant.
 */
export const platformSupportKeys = {
  all: ["platform", "support"] as const,
  list: (filters?: { status?: SupportTicketStatus; priority?: string; sla_breached?: boolean }) =>
    [...platformSupportKeys.all, "list", filters ?? {}] as const,
  detail: (id: UUID) => [...platformSupportKeys.all, "detail", id] as const,
};

export function usePlatformSupportList(args?: {
  status?: SupportTicketStatus;
  priority?: string;
  sla_breached?: boolean;
}) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<SupportTicket>>({
    queryKey: platformSupportKeys.list(args),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.support.vendorList(args);
    },
    enabled: !!session,
  });
}

export function usePlatformSupportTicket(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<SupportTicket>({
    queryKey: platformSupportKeys.detail(id ?? ""),
    queryFn: async () => {
      if (!id) throw new Error("Ticket id required");
      const client = createApiClient({ session });
      const res = await client.support.vendorGet(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useVendorReply(id: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<unknown, ApiError, ReplySupportTicketInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.support.vendorReply(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformSupportKeys.detail(id) });
      qc.invalidateQueries({ queryKey: platformSupportKeys.all });
      toast.success("Réponse envoyée au client.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useVendorChangeStatus(id: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SupportTicket, ApiError, SupportTicketStatus>({
    mutationFn: async (status) => {
      const client = createApiClient({ session });
      const res = await client.support.vendorChangeStatus(id, status);
      return res.data;
    },
    onSuccess: (ticket) => {
      qc.invalidateQueries({ queryKey: platformSupportKeys.all });
      qc.invalidateQueries({ queryKey: platformSupportKeys.detail(id) });
      toast.success(`Statut → ${ticket.status}`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
