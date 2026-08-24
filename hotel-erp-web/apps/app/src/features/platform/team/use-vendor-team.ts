"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  InviteVendorStaffArgs,
  PaginatedResult,
  UpdateVendorStaffArgs,
  UUID,
  VendorStaffMember,
} from "@hotel-erp/domain-types";

/**
 * Vendor team hooks (Sprint 6B-2).
 *
 * Backend gated by `auth:sanctum` + `vendor:super_admin`. The
 * `EnsureVendorRole` middleware returns 403 to anyone else, which
 * the toast surfaces as "Accès refusé" so the page can show an
 * explicit "super_admin only" message.
 */
export const vendorTeamKeys = {
  all: ["platform", "team"] as const,
  list: () => [...vendorTeamKeys.all, "list"] as const,
};

export function useVendorStaffList() {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<VendorStaffMember>>({
    queryKey: vendorTeamKeys.list(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.vendor.list();
    },
    enabled: !!session,
  });
}

export function useInviteVendorStaff() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<VendorStaffMember, ApiError, InviteVendorStaffArgs>({
    mutationFn: async (args) => {
      const client = createApiClient({ session });
      const res = await client.vendor.invite(args);
      return res.data;
    },
    onSuccess: (member) => {
      qc.invalidateQueries({ queryKey: vendorTeamKeys.all });
      // Chantier 26 : `vendor_role` (colonne legacy) est `null` pour
      // un membre invité avec un rôle personnalisé — afficher le
      // slug brut ("null" ou `commercial_editor`) violerait la règle
      // « aucun élément technique visible ». `platform_role.name`
      // fonctionne uniformément pour un rôle catalogue ou personnalisé.
      toast.success(`${member.name} ajouté à l'équipe (${member.platform_role?.name ?? "rôle attribué"}).`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateVendorRole() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    VendorStaffMember,
    ApiError,
    { id: UUID; input: UpdateVendorStaffArgs }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.vendor.update(id, input);
      return res.data;
    },
    onSuccess: (member) => {
      qc.invalidateQueries({ queryKey: vendorTeamKeys.all });
      toast.success(`Rôle de ${member.name} mis à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRevokeVendorStaff() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.vendor.revoke(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: vendorTeamKeys.all });
      toast.success("Membre retiré de l'équipe plateforme.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
