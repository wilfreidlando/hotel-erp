"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type {
  Establishment,
  PaginatedResult,
  EstablishmentStatus,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListEstablishmentsParams {
  group_id?: UUID;
  brand_id?: UUID;
  status?: EstablishmentStatus;
  search?: string;
  page?: number;
  per_page?: number;
  [key: string]: unknown;
}

export function useEstablishments(params?: ListEstablishmentsParams) {
  return useQuery<PaginatedResult<Establishment>, ApiError>({
    queryKey: queryKeys.establishments.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listEstablishments(params);
    },
  });
}

export function useEstablishment(id: string | undefined) {
  return useQuery<{ data: Establishment; meta: unknown }, ApiError>({
    queryKey: queryKeys.establishments.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getEstablishment(id!) as Promise<{ data: Establishment; meta: unknown }>;
    },
    enabled: !!id,
  });
}
