"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import type { CurrentSubscription, PaginatedResult, SubscriptionPlan } from "@hotel-erp/domain-types";

/**
 * Per-establishment subscription hooks (Module 7 — back-office view).
 *
 * SA-É1 (D-007, SA-2) — lecture seule : la souscription appartient au
 * groupe, sa gestion vit dans `features/group-subscription`. Un
 * établissement consulte le plan de son groupe, il ne le change pas.
 */

export const subscriptionKeys = {
  all: ["subscription"] as const,
  plans: () => [...subscriptionKeys.all, "plans"] as const,
  current: () => [...subscriptionKeys.all, "current"] as const,
};

export function useSubscriptionPlans() {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<SubscriptionPlan>>({
    queryKey: subscriptionKeys.plans(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.subscription.listPlans();
    },
    enabled: !!session,
  });
}

export function useCurrentSubscription() {
  const { session } = useSessionContext();
  return useQuery<CurrentSubscription | null>({
    queryKey: subscriptionKeys.current(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.subscription.getCurrent();
      return res.data;
    },
    enabled: !!session,
    retry: false,
  });
}
