"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import type {
  CreateSaasPlanInput,
  SaasPlan,
  SaasSubscription,
} from "@hotel-erp/domain-types";

export const platformKeys = {
  all: ["platform"] as const,
  plans: () => [...platformKeys.all, "plans"] as const,
  plan: (id: string) => [...platformKeys.plans(), id] as const,
  subscriptions: () => [...platformKeys.all, "subscriptions"] as const,
  currentSubscription: () => [...platformKeys.subscriptions(), "current"] as const,
};

// =====================================================================
// Plans
// =====================================================================

export function usePlatformPlans() {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.plans(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listPlans();
    },
    enabled: !!session,
  });
}

export function usePlatformPlan(id: string | undefined) {
  const { session } = useSessionContext();
  return useQuery<SaasPlan | null>({
    queryKey: id ? platformKeys.plan(id) : ["platform", "plan", "none"],
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.platform.getPlan(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreatePlatformPlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasPlan, ApiError, CreateSaasPlanInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.platform.createPlan(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: platformKeys.plans() });
      toast.success(`Plan ${data.name} créé.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdatePlatformPlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasPlan, ApiError, { id: string; input: Partial<CreateSaasPlanInput> }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.platform.updatePlan(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: platformKeys.plans() });
      qc.invalidateQueries({ queryKey: platformKeys.plan(data.id) });
      toast.success(`Plan ${data.name} mis à jour.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeletePlatformPlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.platform.deletePlan(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformKeys.plans() });
      toast.success("Plan supprimé.");
    },
    onError: (err) => toast.error(err.message),
  });
}

// =====================================================================
// Subscription actions (tenant-side)
// =====================================================================

export function useCurrentSubscription() {
  const { session } = useSessionContext();
  return useQuery<SaasSubscription | null>({
    queryKey: platformKeys.currentSubscription(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.platform.getCurrentSubscription();
      return res.data;
    },
    enabled: !!session,
  });
}

export function useSubscribe() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasSubscription, ApiError, string>({
    mutationFn: async (planId) => {
      const client = createApiClient({ session });
      const res = await client.platform.subscribe(planId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformKeys.currentSubscription() });
      toast.success("Abonnement souscrit.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useChangePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasSubscription, ApiError, string>({
    mutationFn: async (planId) => {
      const client = createApiClient({ session });
      const res = await client.platform.changePlan(planId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformKeys.currentSubscription() });
      toast.success("Changement de plan planifié.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useCancelSubscription() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasSubscription, ApiError, void>({
    mutationFn: async () => {
      const client = createApiClient({ session });
      const res = await client.platform.cancelSubscription();
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformKeys.currentSubscription() });
      toast.success("Abonnement annulé.");
    },
    onError: (err) => toast.error(err.message),
  });
}
