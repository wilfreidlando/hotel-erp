"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { groupEstablishmentsKeys } from "./use-group-establishments";
import type {
  CreateGroupEstablishmentInput,
  GroupEstablishment,
  UpdateGroupEstablishmentInput,
} from "@hotel-erp/domain-types";

/**
 * Mutations — façade CRUD sur les établissements du groupe.
 *
 * Conso :
 *   - POST   /api/v1/group/establishments        → `create`
 *   - PATCH  /api/v1/group/establishments/{id}   → `update`
 *   - DELETE /api/v1/group/establishments/{id}   → `delete`
 *
 * Le backend valide les entrées via FormRequest ; côté front on ne
 * refait aucune validation métier (règle "pas de règle métier dans
 * l'écran"). On se contente d'invalider le cache du listing et de
 * notifier l'utilisateur.
 *
 * Note ADR-0031 : `client.group.createEstablishment(input)` ne reçoit
 * **jamais** d'identifiant de groupe. Le périmètre est résolu côté
 * serveur par `EnsureGroupContext`.
 */
function invalidate(client: ReturnType<typeof useQueryClient>, id?: string) {
  client.invalidateQueries({ queryKey: groupEstablishmentsKeys.list() });
  if (id) {
    client.invalidateQueries({ queryKey: groupEstablishmentsKeys.detail(id) });
  }
}

export function useCreateGroupEstablishment() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GroupEstablishment, ApiError, CreateGroupEstablishmentInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.createEstablishment(input);
      return res.data;
    },
    onSuccess: (data) => {
      invalidate(qc, data.id);
      toast.success(`L'établissement ${data.name} a été créé.`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useUpdateGroupEstablishment() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    GroupEstablishment,
    ApiError,
    { id: string; input: UpdateGroupEstablishmentInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.updateEstablishment(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      invalidate(qc, data.id);
      toast.success(`L'établissement ${data.name} a été mis à jour.`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useDeleteGroupEstablishment() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { id: string; name: string }>({
    mutationFn: async ({ id }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      await client.group.deleteEstablishment(id);
    },
    onSuccess: (_void, vars) => {
      invalidate(qc, vars.id);
      toast.success(`L'établissement ${vars.name} a été supprimé.`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}