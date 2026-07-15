"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { CurrentSubscription, PaginatedResult, SubscriptionPlan } from "@hotel-erp/domain-types";

export function useSubscriptionPlans() {
  return useQuery<PaginatedResult<SubscriptionPlan>, ApiError>({
    queryKey: queryKeys.subscription.plans(),
    queryFn: async () => {
      const client = getApiClient();
      return client.listSubscriptionPlans();
    },
  });
}

export function useCurrentSubscription() {
  return useQuery<{ data: CurrentSubscription | null; meta: unknown }, ApiError>({
    queryKey: queryKeys.subscription.current(),
    queryFn: async () => {
      const client = getApiClient();
      return client.getCurrentSubscription();
    },
  });
}
