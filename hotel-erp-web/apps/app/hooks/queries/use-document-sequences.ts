"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { DocumentSequence, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export function useDocumentSequences(params?: { establishment_id?: UUID }) {
  return useQuery<PaginatedResult<DocumentSequence>, ApiError>({
    queryKey: queryKeys.documentSequences.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listDocumentSequences(params ?? {});
    },
  });
}
