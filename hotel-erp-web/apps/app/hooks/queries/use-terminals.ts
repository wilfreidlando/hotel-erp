"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { PaginatedResult, Terminal, TerminalStatus, UUID } from "@hotel-erp/domain-types";

export function useTerminals(params?: { establishment_id?: UUID; status?: TerminalStatus }) {
  return useQuery<PaginatedResult<Terminal>, ApiError>({
    queryKey: queryKeys.terminals.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listTerminals(params);
    },
  });
}

export function useTerminal(id: string | undefined) {
  return useQuery<{ data: Terminal; meta: unknown }, ApiError>({
    queryKey: queryKeys.terminals.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getTerminal(id!) as Promise<{ data: Terminal; meta: unknown }>;
    },
    enabled: !!id,
  });
}
