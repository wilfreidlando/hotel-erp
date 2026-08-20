"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  CreateSupportTicketInput,
  PaginatedResult,
  ReplySupportTicketInput,
  SupportTicket,
  SupportTicketStatus,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Owner-side support hooks (Sprint 6B-3).
 *
 * These hit `/api/v1/support/*` (tenant-scoped, the customer can
 * only see / act on tickets of the current establishment).
 */
export const supportKeys = {
  all: ["support"] as const,
  list: (status?: SupportTicketStatus) =>
    [...supportKeys.all, "list", { status: status ?? "all" }] as const,
  detail: (id: UUID) => [...supportKeys.all, "detail", id] as const,
};

export function useSupportTicketList(args?: { status?: SupportTicketStatus }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<SupportTicket>>({
    queryKey: supportKeys.list(args?.status),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.support.ownerList(args);
    },
    enabled: !!session,
  });
}

export function useSupportTicket(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<SupportTicket>({
    queryKey: supportKeys.detail(id ?? ""),
    queryFn: async () => {
      if (!id) throw new Error("Ticket id is required");
      const client = createApiClient({ session });
      const res = await client.support.ownerGet(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateSupportTicket() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SupportTicket, ApiError, CreateSupportTicketInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.support.ownerCreate(input);
      return res.data;
    },
    onSuccess: (ticket) => {
      qc.invalidateQueries({ queryKey: supportKeys.all });
      toast.success("Ticket créé — l'équipe Maison vous répond sous 24h.");
      return ticket;
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useReplySupportTicket(ticketId: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<unknown, ApiError, ReplySupportTicketInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.support.ownerReply(ticketId, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: supportKeys.detail(ticketId) });
      qc.invalidateQueries({ queryKey: supportKeys.all });
      toast.success("Réponse envoyée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
