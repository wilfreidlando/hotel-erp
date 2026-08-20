"use client";

import {
  useQuery,
  useMutation,
  useQueryClient,
  keepPreviousData,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import {
  ApiError,
  type ChangePasswordArgs,
  type CreateUserArgs,
  type UpdateUserArgs,
} from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  PaginatedResult,
  Session,
  User,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Module 4 — Identity hooks.
 *
 * Mirrors `AuthClient` user + session methods. `Roles`/`Invitations`
 * operations are not yet exposed in the api-client; only users and
 * sessions are wired here.
 */

export function useUserList(args?: { search?: string; role?: string }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<User>>({
    queryKey: ["identity", "users", "list", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.users.listUsers(args);
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function useCurrentUser() {
  const { session } = useSessionContext();
  return useQuery<User | null>({
    queryKey: ["identity", "users", "me"],
    queryFn: async (): Promise<User | null> => {
      if (!session) return null;
      const client = createApiClient({ session });
      const res = await client.users.getMe();
      return res.data;
    },
    enabled: !!session,
  });
}

export function useCreateUser() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<User, ApiError, CreateUserArgs>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.users.createUser(input);
      return res.data;
    },
    onSuccess: (u) => {
      qc.invalidateQueries({ queryKey: ["identity", "users"] });
      toast.success(`Utilisateur ${u.name} créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateUser() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<User, ApiError, { id: UUID; input: UpdateUserArgs }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.users.updateUser(id, input);
      return res.data;
    },
    onSuccess: (u) => {
      qc.invalidateQueries({ queryKey: ["identity", "users"] });
      qc.invalidateQueries({ queryKey: ["identity", "users", "me"] });
      toast.success(`Profil mis à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useChangeUserPassword() {
  const { session } = useSessionContext();
  const toast = useToast();
  return useMutation<{ changed: boolean }, ApiError, { id: UUID; args: ChangePasswordArgs }>({
    mutationFn: async ({ id, args }) => {
      const client = createApiClient({ session });
      const res = await client.users.changePassword(id, args);
      return res.data;
    },
    onSuccess: () => toast.success("Mot de passe modifié."),
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteUser() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.users.deleteUser(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["identity", "users"] });
      toast.success("Utilisateur supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useSessions() {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Session>>({
    queryKey: ["identity", "sessions", "list"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.users.listSessions();
    },
    enabled: !!session,
  });
}

export function useRevokeSession() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.users.revokeSession(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["identity", "sessions"] });
      toast.success("Session révoquée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRevokeOtherSessions() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<{ revoked: number }, ApiError, void>({
    mutationFn: async () => {
      const client = createApiClient({ session });
      const res = await client.users.revokeOtherSessions();
      return res.data;
    },
    onSuccess: (result) => {
      qc.invalidateQueries({ queryKey: ["identity", "sessions"] });
      toast.success(`${result.revoked} session(s) révoquée(s).`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

