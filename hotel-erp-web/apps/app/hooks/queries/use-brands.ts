"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { Brand, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export function useBrands(params?: { group_id?: UUID }) {
  return useQuery<PaginatedResult<Brand>, ApiError>({
    queryKey: queryKeys.brands.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listBrands(params);
    },
  });
}

export function useBrand(id: string | undefined) {
  return useQuery<{ data: Brand; meta: unknown }, ApiError>({
    queryKey: queryKeys.brands.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getBrand(id!) as Promise<{ data: Brand; meta: unknown }>;
    },
    enabled: !!id,
  });
}

export function useBrandsByGroup(groupId: UUID | undefined) {
  return useQuery<Brand[], ApiError>({
    queryKey: queryKeys.brands.list({ group_id: groupId }),
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.listBrands({ group_id: groupId });
      return res.data;
    },
    enabled: !!groupId,
  });
}
