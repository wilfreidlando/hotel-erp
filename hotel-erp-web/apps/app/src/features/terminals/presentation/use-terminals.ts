"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type { PaginatedResult, Terminal, UUID } from "@hotel-erp/domain-types";

export interface ListTerminalsArgs {
  establishment_id?: UUID;
  status?: string;
  page?: number;
  per_page?: number;
}

export function useTerminalList(args?: ListTerminalsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Terminal>>({
    queryKey: queryKeys.terminals.list(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.establishments.listEstablishmentTerminals(args?.establishment_id ?? "", args);
    },
    enabled: !!session && !!args?.establishment_id,
  });
}

export function useRevokeTerminal() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Terminal, ApiError, { id: string; reason?: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.revokeTerminal(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.terminals.all });
      toast.success("Terminal révoqué.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDecommissionTerminal() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Terminal, ApiError, { id: string; reason?: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.decommissionTerminal(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.terminals.all });
      toast.success("Terminal mis hors service.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useIssueTerminalPowerSyncToken() {
  const { session } = useSessionContext();
  const toast = useToast();
  return useMutation<
    { token: string; expires_at: string; establishment_id: UUID; audience: string },
    ApiError,
    string
  >({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.establishments.issueTerminalPowerSyncToken(id);
      return res.data;
    },
    onSuccess: (data) => {
      toast.success("Token PowerSync généré (expire le " + new Date(data.expires_at).toLocaleString() + ").");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
