"use client";

import * as React from "react";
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
  AssignRoleInput,
  EstablishmentRole,
  EstablishmentRolePermission,
  PaginatedResult,
  PermissionOverride,
  Role,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Module 4 — Roles hooks.
 *
 * The backend exposes only `listRoles` (catalogue, read-only at
 * controller level — `Role` itself isn't CRUD-able; it's seed-managed).
 * Per-user assignment goes through `/users/{userId}/roles`.
 *
 * The active establishment_id is required by `AssignRoleRequest` and
 * must come from the user's session (server-resolved).
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : les hooks
 * RBAC « établissement » (via `EstablishmentsClient`) rejoignent les
 * hooks RBAC « utilisateur » (`users.listRoles`, etc.). Ils sont
 * exploités par `<RoleComposer>` (apps/app/src/features/rbac/) au
 * niveau établissement.
 */

export function useRoleList() {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Role>>({
    queryKey: queryKeys.auth.roles(),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.users.listRoles();
    },
    enabled: !!session,
  });
}

/**
 * Hook scopé **établissement** (étape 1 fondation rôles). Injecté
 * dans `<RoleComposer>` par la page `/(backoffice)/identity/roles`.
 * Couvre :
 *  - GET /establishment/permissions — catalogue des permissions
 *  - GET /establishment/roles — catalogue + customs
 *  - POST /establishment/roles — création d'un rôle custom
 *  - PATCH /establishment/roles/{id}/permissions — composition libre
 *  - DELETE /establishment/roles/{id} — suppression d'un rôle custom
 *
 * Le composant `<RoleComposer>` reçoit ces données via props :
 * `<RoleComposer roles={rbac.roles} permissions={rbac.permissions} ... />`
 * — pas de `scope` dans la signature du composant (règle U15).
 */
export function useEstablishmentRoles() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const permissions = useQuery({
    queryKey: queryKeys.rbac.establishment.permissions(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const resp = await client.establishments.listPermissions();
      return resp.data;
    },
    enabled: !!session,
  });

  const roles = useQuery({
    queryKey: queryKeys.rbac.establishment.roles(),
    queryFn: async () => {
      const client = createApiClient({ session });
      const resp = await client.establishments.listRoles();
      return resp.data;
    },
    enabled: !!session,
  });

  // Chantier 26 : `GET establishment/roles` éager-charge désormais
  // `permissions:id` par rôle (backend) — la matrice rôle × permission
  // se dérive directement de `roles.data`, sans un second aller-retour
  // réseau par rôle (l'ancien patron faisait 1 + N requêtes à chaque
  // montage de `/identity/roles`).
  const assignments = React.useMemo(
    () =>
      ((roles.data as EstablishmentRole[] | undefined) ?? []).map((role) => ({
        role_id: role.id,
        permission_ids: (role.permissions ?? []).map((p) => p.id),
      })),
    [roles.data],
  );

  const createRole = useMutation({
    mutationFn: async (input: {
      slug: string;
      name: string;
      description?: string | null;
    }) => {
      const client = createApiClient({ session });
      const resp = await client.establishments.createRole(input);
      return resp.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.rbac.establishment.roles() });
      toast.success("Rôle créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });

  const replaceRolePermissions = useMutation({
    mutationFn: async (input: { roleId: string; add: string[]; remove: string[] }) => {
      const client = createApiClient({ session });
      const resp = await client.establishments.updateRolePermissions(input.roleId, {
        add: input.add,
        remove: input.remove,
      });
      return resp.data;
    },
    onSuccess: () => {
      // Chantier 26 : `assignments` n'est plus une query séparée — la
      // matrice se dérive de `roles`, c'est donc lui qu'il faut
      // invalider pour refléter la composition sauvegardée.
      qc.invalidateQueries({ queryKey: queryKeys.rbac.establishment.roles() });
      toast.success("Composition mise à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });

  const deleteRole = useMutation({
    mutationFn: async (roleId: string) => {
      const client = createApiClient({ session });
      await client.establishments.deleteRole(roleId);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.rbac.establishment.roles() });
      toast.success("Rôle supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });

  return {
    roles: (roles.data as EstablishmentRole[] | undefined) ?? [],
    permissions:
      (permissions.data as { permissions: EstablishmentRolePermission[] } | undefined)
        ?.permissions ?? [],
    assigned: assignments,
    isLoading: permissions.isLoading || roles.isLoading,
    error: permissions.error ?? roles.error,
    createRole: createRole.mutateAsync,
    replaceRolePermissions: replaceRolePermissions.mutateAsync,
    deleteRole: (input: { roleId: string }) => deleteRole.mutateAsync(input.roleId),
  };
}

export function useAssignRole() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<unknown, ApiError, { userId: UUID; input: AssignRoleInput }>({
    mutationFn: async ({ userId, input }) => {
      const client = createApiClient({ session });
      const res = await client.users.assignRole(userId, input);
      return res.data;
    },
    onSuccess: () => {
      // Bug réel corrigé (Chantier 26) : `queryKeys.auth.users()`
      // (["auth","users"]) n'est la clé de requête d'aucun hook réel
      // — `IdentityListPage` charge sa liste via `useUserList()`
      // (["identity","users","list",...]), un namespace totalement
      // différent. L'attribution réussissait côté serveur (toast
      // affiché) mais la liste affichée à l'écran ne se rafraîchissait
      // jamais, sans rechargement manuel de la page.
      qc.invalidateQueries({ queryKey: ["identity", "users"] });
      toast.success("Rôle attribué.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/** GET /establishment/roles/{id}/permissions — permissions par défaut d'un rôle. */
export function useRolePermissionsFor(roleId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<EstablishmentRolePermission[]>({
    queryKey: ["rbac", "establishment", "role-permissions", roleId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.establishments.getRolePermissions(roleId as UUID);
      return res.data?.permissions ?? [];
    },
    enabled: !!session && !!roleId,
  });
}

/**
 * D-021 §3 — overrides par utilisateur (ADR-0032). Chantier 10 (23
 * août 2026) : premier écran à consommer ce mécanisme jusqu'ici
 * entièrement backend, sans appelant nulle part dans le dépôt.
 */
export function usePermissionOverrides(userId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<PermissionOverride[]>({
    queryKey: ["rbac", "establishment", "permission-overrides", userId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.establishments.listPermissionOverrides(userId as UUID);
      return res.data;
    },
    enabled: !!session && !!userId,
  });
}

export function useGrantPermissionOverride() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    unknown,
    ApiError,
    { userId: UUID; userRoleId: UUID; permissionSlug: string; reason?: string }
  >({
    mutationFn: async ({ userId, userRoleId, permissionSlug, reason }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.grantPermissionOverride(userId, {
        user_role_id: userRoleId,
        permission_slug: permissionSlug,
        reason: reason ?? null,
      });
      return res.data;
    },
    onSuccess: (_data, { userId }) => {
      qc.invalidateQueries({ queryKey: ["rbac", "establishment", "permission-overrides", userId] });
      toast.success("Permission retirée pour cet utilisateur.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRevokePermissionOverride() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { userId: UUID; overrideId: UUID }>({
    mutationFn: async ({ userId, overrideId }) => {
      const client = createApiClient({ session });
      await client.establishments.revokePermissionOverride(userId, overrideId);
    },
    onSuccess: (_data, { userId }) => {
      qc.invalidateQueries({ queryKey: ["rbac", "establishment", "permission-overrides", userId] });
      toast.success("Permission restaurée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRevokeRole() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    void,
    ApiError,
    { userId: UUID; userRoleId: UUID; reason?: string }
  >({
    mutationFn: async ({ userId, userRoleId, reason }) => {
      const client = createApiClient({ session });
      await client.users.revokeRole(
        userId,
        userRoleId,
        reason ? { reason } : undefined,
      );
    },
    onSuccess: () => {
      // Même correctif que useAssignRole ci-dessus.
      qc.invalidateQueries({ queryKey: ["identity", "users"] });
      toast.success("Rôle retiré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

