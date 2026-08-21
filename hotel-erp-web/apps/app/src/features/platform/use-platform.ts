"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  CreatePlatformRoleInput,
  CreateSaasPlanInput,
  ListSubscriptionInvoicesArgs,
  PlatformAnalyticsPeriod,
  PlatformKpis,
  PlatformRole,
  PlatformTenant,
  SaasPlan,
  SaasSubscription,
  SubscriptionInvoiceStatus,
  UpdatePlatformRolePermissionsInput,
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
  tenants: (groupId?: string) =>
    [...platformKeys.all, "tenants", { group_id: groupId ?? "all" }] as const,
  groups: () => [...platformKeys.all, "groups"] as const,
  pendingValidation: () => [...platformKeys.all, "establishments", "pending-validation"] as const,
  rbacPermissions: () => [...platformKeys.all, "rbac", "permissions"] as const,
  rbacRoles: () => [...platformKeys.all, "rbac", "roles"] as const,
  invoices: (status?: string, groupId?: string) =>
    [...platformKeys.all, "billing", "invoices", { status: status ?? "all", group_id: groupId ?? "all" }] as const,
  invoice: (id: string) => [...platformKeys.all, "billing", "invoices", id] as const,
};

// =====================================================================
// KPIs (live, replaces hard-coded placeholders on dashboard)
// =====================================================================

export function usePlatformKpis(period: PlatformAnalyticsPeriod = "ytd") {
  const { session } = useSessionContext();
  return useQuery<PlatformKpis>({
    queryKey: [...platformKeys.kpis(), period],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.platform.getKpis({ period });
      return res.data;
    },
    enabled: !!session,
  });
}

// =====================================================================
// Cross-tenant tenants (every establishment across all groups)
// =====================================================================

export function usePlatformTenants(args?: { groupId?: string }) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.tenants(args?.groupId),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listTenants(
        args?.groupId ? { group_id: args.groupId } : undefined,
      );
    },
    enabled: !!session,
  });
}

export function usePlatformEstablishment(id: string | undefined) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: [...platformKeys.tenants(), id],
    queryFn: async () => {
      if (!id) {
        throw new Error("Establishment id required");
      }
      const client = createApiClient({ session });
      return client.platform.getEstablishment(id);
    },
    enabled: !!session && !!id,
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
export function usePlatformGroups()
{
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

export function usePlatformGroup(id: string | undefined)
{
  const { session } = useSessionContext();
  return useQuery({
    queryKey: [...platformKeys.groups(), id],
    queryFn: async () => {
      if (!id) {
        throw new Error("Group id required");
      }
      const client = createApiClient({ session });
      return client.platform.getGroup(id);
    },
    enabled: !!session && !!id,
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// RBAC — rôles et permissions plateforme (D-046, ADR-0037)
// =====================================================================

export function usePlatformPermissions() {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.rbacPermissions(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.platform.listPermissions();
      return res.data;
    },
    enabled: !!session,
  });
}

export function usePlatformRoles() {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.rbacRoles(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.platform.listRoles();
      return res.data;
    },
    enabled: !!session,
  });
}

export function usePlatformRolePermissions(id: UUID | null) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: id ? [...platformKeys.rbacRoles(), id] : ["platform", "rbac", "roles", "none"],
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.platform.getRolePermissions(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreatePlatformRole() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PlatformRole, ApiError, CreatePlatformRoleInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.platform.createRole(input);
      return res.data;
    },
    onSuccess: (data) => {
      void qc.invalidateQueries({ queryKey: platformKeys.rbacRoles() });
      toast.success(`Rôle « ${data.name} » créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdatePlatformRolePermissions() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PlatformRole, ApiError, { id: UUID; input: UpdatePlatformRolePermissionsInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.platform.updateRolePermissions(id, input);
      return res.data;
    },
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: platformKeys.rbacRoles() });
      toast.success("Permissions mises à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeletePlatformRole() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.platform.deleteRole(id);
    },
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: platformKeys.rbacRoles() });
      toast.success("Rôle supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Vue consolidée pour `<RoleComposer>` au périmètre plateforme.
 * Étape 1 fondation rôles (chantier 17, 17 août 2026).
 */
export function usePlatformRbac() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const permissions = usePlatformPermissions();
  const roles = usePlatformRoles();

  // Charge l'assignation pour chaque rôle. Petit volume (5 rôles
  // système max côté plateforme), on peut charger en parallèle.
  const assignments = useQuery({
    queryKey: ["platform", "rbac", "assignments"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const list = await client.platform.listRoles();
      const entries = await Promise.all(
        (list.data ?? []).map(async (role) => {
          const resp = await client.platform.getRolePermissions(role.id);
          return {
            role_id: role.id,
            permission_ids: (resp.data?.permissions ?? []).map((p) => p.id),
          };
        }),
      );
      return entries;
    },
    enabled: !!session && !!roles.data,
  });

  const createRole = useMutation({
    mutationFn: async (input: { slug: string; name: string; description?: string | null }) => {
      const client = createApiClient({ session });
      const resp = await client.platform.createRole(input);
      return resp.data;
    },
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: platformKeys.rbacRoles() });
      toast.success("Rôle créé.");
    },
    onError: (err: ApiError) => toast.error(friendlyApiMessage(err)),
  });

  const updatePerm = useUpdatePlatformRolePermissions();
  const deleteRole = useDeletePlatformRole();

  return {
    roles: (roles.data ?? []) as Array<{
      id: string;
      slug: string;
      name: string;
      description: string | null;
      is_system: boolean;
    }>,
    permissions: (permissions.data as { permissions: Array<{
      id: string;
      slug: string;
      name: string;
      group: string;
      description: string | null;
      is_sensitive: boolean;
    }> } | undefined)?.permissions ?? [],
    assigned: (assignments.data ?? []) as Array<{ role_id: string; permission_ids: string[] }>,
    isLoading:
      permissions.isLoading || roles.isLoading || assignments.isLoading,
    error: permissions.error ?? roles.error ?? assignments.error,
    createRole: async (input: { slug: string; name: string; description?: string | null }) => {
      await createRole.mutateAsync(input);
    },
    /**
     * Sauvegarde par lot : envoie `add` (permissions à ajouter) et
     * `remove` (permissions à retirer) en un seul appel PATCH. La
     * matrice UI calcule ces deltas côté composant `RoleComposer`.
     */
    replaceRolePermissions: async (input: { roleId: string; add: string[]; remove: string[] }) => {
      await updatePerm.mutateAsync({
        id: input.roleId,
        input: {
          add: input.add,
          remove: input.remove,
        },
      });
    },
    deleteRole: async (input: { roleId: string }) => {
      await deleteRole.mutateAsync(input.roleId);
    },
  };
}

// =====================================================================
// Facturation SaaS — cycle complet (D-046, chantier 15 lot 6)
// =====================================================================

export function useSubscriptionInvoices(args?: ListSubscriptionInvoicesArgs) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: platformKeys.invoices(args?.status, args?.group_id),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.platform.listInvoices(args);
    },
    enabled: !!session,
  });
}

export function useSubscriptionInvoice(id: UUID | null) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: id ? platformKeys.invoice(id) : ["platform", "billing", "invoices", "none"],
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.platform.getInvoice(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

/**
 * Télécharge le PDF d'une facture SaaS et l'ouvre dans un nouvel
 * onglet — le jeton d'authentification vit en `localStorage`, un
 * lien `<a href>` classique ne peut pas le porter (ADR-0034).
 */
export function useDownloadInvoicePdf() {
  const { session } = useSessionContext();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const blob = await client.platform.downloadInvoicePdf(id);
      const url = URL.createObjectURL(blob);
      window.open(url, "_blank", "noopener,noreferrer");
      setTimeout(() => URL.revokeObjectURL(url), 60_000);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useChangeInvoiceStatus() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { id: UUID; status: SubscriptionInvoiceStatus }>({
    mutationFn: async ({ id, status }) => {
      const client = createApiClient({ session });
      await client.platform.changeInvoiceStatus(id, status);
    },
    onSuccess: (_data, { id }) => {
      void qc.invalidateQueries({ queryKey: platformKeys.invoice(id) });
      void qc.invalidateQueries({ queryKey: [...platformKeys.all, "billing", "invoices"] });
      toast.success("Statut de la facture mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useIssueInvoiceCreditNote() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { id: UUID; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      await client.platform.issueInvoiceCreditNote(id, reason);
    },
    onSuccess: (_data, { id }) => {
      void qc.invalidateQueries({ queryKey: platformKeys.invoice(id) });
      void qc.invalidateQueries({ queryKey: [...platformKeys.all, "billing", "invoices"] });
      toast.success("Avoir émis — la facture est désormais annulée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useGenerateInvoiceForSubscription() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (subscriptionId) => {
      const client = createApiClient({ session });
      await client.platform.generateInvoiceForSubscription(subscriptionId);
    },
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: [...platformKeys.all, "billing", "invoices"] });
      toast.success("Facture générée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
