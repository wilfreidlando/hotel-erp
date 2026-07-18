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
import { queryKeys } from "@hotel-erp/query";
import type {
  AssignRoleInput,
  PaginatedResult,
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
      qc.invalidateQueries({ queryKey: queryKeys.auth.users() });
      toast.success("Rôle attribué.");
    },
    onError: (err) => toast.error(err.message),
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
      qc.invalidateQueries({ queryKey: queryKeys.auth.users() });
      toast.success("Rôle retiré.");
    },
    onError: (err) => toast.error(err.message),
  });
}

