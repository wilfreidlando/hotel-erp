"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { Group, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export function useGroups(params?: { status?: string }) {
  return useQuery<PaginatedResult<Group>, ApiError>({
    queryKey: queryKeys.groups.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listGroups(params);
    },
  });
}

export function useGroup(id: string | undefined) {
  return useQuery<{ data: Group; meta: unknown }, ApiError>({
    queryKey: queryKeys.groups.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getGroup(id!) as Promise<{ data: Group; meta: unknown }>;
    },
    enabled: !!id,
  });
}

export function useAllGroups() {
  // Helper for selects: a flat list ignoring pagination.
  return useQuery<Group[], ApiError>({
    queryKey: queryKeys.groups.list({ status: "active" }),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.listGroups({ status: "active" });
      return res.data;
    },
  });
}
