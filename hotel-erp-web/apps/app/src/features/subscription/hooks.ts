"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import type {
  CancelSubscriptionInput,
  ChangePlanInput,
  CreateSubscriptionInput,
  CurrentSubscription,
  PaginatedResult,
  SubscriptionPlan,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Per-tenant subscription hooks (Module 7 — back-office view).
 *
 * The platform-admin console uses a separate set of hooks in
 * `features/platform/use-platform.ts` that hit `/platform/*` routes.
 * The hooks here target the `/subscription/*` routes and operate on
 * the CURRENT establishment only.
 */

export const subscriptionKeys = {
  all: ["subscription"] as const,
  plans: () => [...subscriptionKeys.all, "plans"] as const,
  current: () => [...subscriptionKeys.all, "current"] as const,
};

// ---- Queries ---------------------------------------------------------------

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
    retry: (failureCount, err) => {
      // 404 = no subscription yet — not an error worth retrying.
      if (err instanceof ApiError && err.status === 404) return false;
      return failureCount < 2;
    },
  });
}

// ---- Mutations -------------------------------------------------------------

export function useSubscribe() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CurrentSubscription, ApiError, CreateSubscriptionInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.subscription.subscribe(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: subscriptionKeys.all });
      toast.success("Abonnement activé.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useChangePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CurrentSubscription, ApiError, ChangePlanInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.subscription.changePlan(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: subscriptionKeys.all });
      toast.success("Plan modifié.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useCancelSubscription() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CurrentSubscription, ApiError, CancelSubscriptionInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.subscription.cancel(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: subscriptionKeys.all });
      toast.success("Abonnement annulé.");
    },
    onError: (err) => toast.error(err.message),
  });
}

/** Helper for plan picker components. */
export function findPlanById(
  data: PaginatedResult<SubscriptionPlan> | undefined,
  planId: UUID | undefined,
): SubscriptionPlan | null {
  if (!data || !planId) return null;
  return data.data.find((p) => p.id === planId) ?? null;
}
