"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { PaginatedResult, Policy, PolicyType, UUID } from "@hotel-erp/domain-types";

export function usePolicies(type: PolicyType, params?: { establishment_id?: UUID }) {
  return useQuery<PaginatedResult<Policy>, ApiError>({
    queryKey: queryKeys.policies.list(type),
    queryFn: async () => {
      const client = getApiClient();
      return client.listPolicies({ type, ...params });
    },
    enabled: !!type,
  });
}

export function usePolicy(type: PolicyType, id: string | undefined) {
  return useQuery<{ data: Policy; meta: unknown }, ApiError>({
    queryKey: queryKeys.policies.detail(type, id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getPolicy(id!) as Promise<{ data: Policy; meta: unknown }>;
    },
    enabled: !!id,
  });
}
