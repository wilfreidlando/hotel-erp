"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import type {
  CreateSaasPlanInput,
  PlatformKpis,
  PlatformTenant,
  SaasPlan,
  SaasSubscription,
  UUID,
} from "@hotel-erp/domain-types";

export const platformKeys = {
  all: ["platform"] as const,
  plans: () => [...platformKeys.all, "plans"] as const,
  plan: (id: string) => [...platformKeys.plans(), id] as const,
  subscriptions: (status?: string) =>
    [...platformKeys.all, "subscriptions", { status: status ?? "all" }] as const,
  currentSubscription: () => [...platformKeys.all, "subscriptions", "current"] as const,
  kpis: () => [...platformKeys.all, "kpis"] as const,
  tenants: () => [...platformKeys.all, "tenants"] as const,
  groups: () => [...platformKeys.all, "groups"] as const,
  pendingValidation: () => [...platformKeys.all, "establishments", "pending-validation"] as const,
};

// =====================================================================
// KPIs (live, replaces hard-coded placeholders on dashboard)
// =====================================================================

export function usePlatformKpis() {
  const { session } = useSessionContext();
  return useQuery<PlatformKpis>({
    queryKey: platformKeys.kpis(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.platform.getKpis();
      return res.data;
    },
    enabled: !!session,
  });
}

// =====================================================================
// Cross-tenant tenants (every establishment across all groups)
// =====================================================================

export function usePlatformTenants() {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.tenants(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listTenants();
    },
    enabled: !!session,
  });
}

// =====================================================================
// Cross-tenant subscriptions (operational visibility across the fleet)
// =====================================================================

export function usePlatformSubscriptions(args?: { status?: SaasSubscription["status"] }) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.subscriptions(args?.status),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listSubscriptions({
        status: args?.status,
      });
    },
    enabled: !!session,
  });
}

// =====================================================================
// Cross-tenant groups (commercial SaaS tenants)
// =====================================================================

export function usePlatformGroups() {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.groups(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listGroups();
    },
    enabled: !!session,
  });
}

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

export function usePlatformPlan(id: UUID | undefined) {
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
  return useMutation<SaasPlan, ApiError, { id: UUID; input: Partial<CreateSaasPlanInput> }>({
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
  return useMutation<void, ApiError, UUID>({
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
// Subscription actions — cross-groupe uniquement (all-subscriptions).
//
// Un compte plateforme n'a pas de souscription « à lui » : SA-É1
// (D-007, SA-2) rattache la souscription au groupe. `useCurrentSubscription`/
// `useSubscribe`/`useChangePlan`/`useCancelSubscription` (tenant-side,
// C-1) ont été retirés avec l'écran `/platform/subscriptions` qu'ils
// servaient seuls — redondant avec `/platform/all-subscriptions`
// ci-dessous, qui agit sur une souscription précise par `subscription_id`.
// =====================================================================

export function useSuspendSubscription() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasSubscription, ApiError, { id: UUID; reason?: string | null }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.platform.adminSuspendSubscription({ id, reason: reason ?? null });
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformKeys.all });
      toast.success("Abonnement suspendu.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useReactivateSubscription() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SaasSubscription, ApiError, { id: UUID }>({
    mutationFn: async ({ id }) => {
      const client = createApiClient({ session });
      const res = await client.platform.adminReactivateSubscription({ id });
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: platformKeys.all });
      toast.success("Abonnement réactivé.");
    },
    onError: (err) => toast.error(err.message),
  });
}

// =====================================================================
// File de validation des établissements (SA-10, SA-11)
// =====================================================================

export function usePendingValidationEstablishments() {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.pendingValidation(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listPendingValidationEstablishments();
    },
    enabled: !!session,
  });
}

export function useValidateEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PlatformTenant, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.platform.validateEstablishment(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: platformKeys.pendingValidation() });
      qc.invalidateQueries({ queryKey: platformKeys.tenants() });
      toast.success(`Établissement « ${data.name} » validé.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useRejectEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PlatformTenant, ApiError, { id: UUID; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.platform.rejectEstablishment({ id, reason });
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: platformKeys.pendingValidation() });
      qc.invalidateQueries({ queryKey: platformKeys.tenants() });
      toast.success(`Établissement « ${data.name} » refusé.`);
    },
    onError: (err) => toast.error(err.message),
  });
}
