"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { Department, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export function useDepartments(params?: { establishment_id?: UUID }) {
  return useQuery<PaginatedResult<Department>, ApiError>({
    queryKey: queryKeys.departments.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listDepartments(params);
    },
  });
}

export function useDepartment(id: string | undefined) {
  return useQuery<{ data: Department; meta: unknown }, ApiError>({
    queryKey: queryKeys.departments.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getDepartment(id!) as Promise<{ data: Department; meta: unknown }>;
    },
    enabled: !!id,
  });
}
