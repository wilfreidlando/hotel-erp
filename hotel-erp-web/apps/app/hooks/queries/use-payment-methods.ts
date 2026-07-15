"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { PaginatedResult, PaymentMethod, UUID } from "@hotel-erp/domain-types";

export function usePaymentMethods(params?: { establishment_id?: UUID }) {
  return useQuery<PaginatedResult<PaymentMethod>, ApiError>({
    queryKey: queryKeys.paymentMethods.list(params),
    queryFn: async () => {
      const client = getApiClient();
      return client.listPaymentMethods(params ?? {});
    },
  });
}
