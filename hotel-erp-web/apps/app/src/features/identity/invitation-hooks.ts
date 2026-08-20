"use client";

import {
  useQuery,
  useMutation,
  useQueryClient,
  keepPreviousData,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  CreateInvitationInput,
  Invitation,
  PaginatedResult,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Module 4 — Invitations hooks.
 *
 * The backend keeps a global invitation catalogue per establishment,
 * resolved via Sanctum auth + the X-Establishment-Id header. The UI
 * uses `useEstablishmentId()` (state) for create; list/revoke only
 * need a valid session.
 */

export interface ListInvitationArgs {
  status?: "pending" | "accepted" | "revoked" | "expired";
  search?: string;
}

export function useInvitationList(args?: ListInvitationArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Invitation>>({
    queryKey: queryKeys.auth.invitations(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.users.listInvitations();
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function useCreateInvitation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Invitation, ApiError, CreateInvitationInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.users.inviteUser(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.auth.invitations() });
      toast.success("Invitation envoyée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRevokeInvitation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { id: UUID; reason?: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      await client.users.revokeInvitation(id, reason ? { reason } : {});
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.auth.invitations() });
      toast.success("Invitation révoquée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

