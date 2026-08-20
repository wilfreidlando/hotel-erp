"use client";

import {
  useQuery,
  useMutation,
  useQueryClient,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  GroupRole,
  GroupRolePermission,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Hook scopé **groupe** (étape 1 fondation rôles, 17 août 2026).
 * Injecté dans `<RoleComposer>` par la page `/group/roles`. Couvre :
 *  - GET /group/permissions — catalogue des permissions groupe
 *  - GET /group/roles — catalogue + customs
 *  - POST /group/roles — création
 *  - PATCH /group/roles/{id}/permissions — composition libre
 *  - DELETE /group/roles/{id} — suppression d'un rôle custom
 *
 * Le composant `<RoleComposer>` consomme les données via props.
 */
export function useGroupRoles() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const permissions = useQuery({
    queryKey: queryKeys.rbac.group.permissions(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const resp = await client.group.listPermissions();
      return resp.data;
    },
    enabled: !!session,
  });

  const roles = useQuery({
    queryKey: queryKeys.rbac.group.roles(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const resp = await client.group.listRoles();
      return resp.data;
    },
    enabled: !!session,
  });

  const assignments = useQuery({
    queryKey: queryKeys.rbac.group.assignments(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const list = await client.group.listRoles();
      const entries = await Promise.all(
        (list.data ?? []).map(async (role) => {
          const resp = await client.group.getRolePermissions(role.id);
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
    mutationFn: async (input: {
      slug: string;
      name: string;
      description?: string | null;
    }) => {
      const client = createApiClient({ session });
      const resp = await client.group.createRole(input);
      return resp.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.rbac.group.roles() });
      toast.success("Rôle créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });

  const togglePermission = useMutation({
    mutationFn: async (input: {
      roleId: UUID;
      permissionId: string;
      currentlyAssigned: boolean;
    }) => {
      const client = createApiClient({ session });
      const resp = await client.group.updateRolePermissions(input.roleId, {
        add: input.currentlyAssigned ? [] : [input.permissionId],
        remove: input.currentlyAssigned ? [input.permissionId] : [],
      });
      return resp.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.rbac.group.assignments() });
      toast.success("Composition mise à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });

  const deleteRole = useMutation({
    mutationFn: async (roleId: UUID) => {
      const client = createApiClient({ session });
      await client.group.deleteRole(roleId);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.rbac.group.roles() });
      toast.success("Rôle supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });

  // Le composant `<RoleComposer>` attend une `EstablishmentRolePermission`
  // (string id, description, is_sensitive). Le backend PHP groupe
  // expose aujourd'hui une shape minimale — on adapte au cast.
  return {
    roles: (roles.data as GroupRole[] | undefined) ?? [],
    permissions: ((permissions.data as { permissions: GroupRolePermission[] } | undefined)
      ?.permissions ?? []
    ).map((p) => ({
      id: p.id,
      slug: p.slug,
      name: p.name,
      group: p.group ?? "group",
      description: null,
      is_sensitive: false,
    })),
    assigned: (assignments.data as { role_id: string; permission_ids: string[] }[] | undefined) ?? [],
    isLoading:
      permissions.isLoading || roles.isLoading || assignments.isLoading,
    error: permissions.error ?? roles.error ?? assignments.error,
    createRole: (async (input: { slug: string; name: string; description?: string | null }) => {
      await createRole.mutateAsync(input);
    }) as (input: { slug: string; name: string; description?: string | null }) => Promise<void>,
    togglePermission: (async (input: {
      roleId: string;
      permissionId: string;
      currentlyAssigned: boolean;
    }) => {
      const client = createApiClient({ session });
      const resp = await client.group.updateRolePermissions(input.roleId, {
        add: input.currentlyAssigned ? [] : [input.permissionId],
        remove: input.currentlyAssigned ? [input.permissionId] : [],
      });
      void resp.data;
    }) as (input: {
      roleId: string;
      permissionId: string;
      currentlyAssigned: boolean;
    }) => Promise<void>,
    deleteRole: (input: { roleId: string }) => deleteRole.mutateAsync(input.roleId),
  };
}
