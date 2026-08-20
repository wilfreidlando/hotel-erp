"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  CreateGroupBrandInput,
  GroupBrand,
  UpdateGroupBrandInput,
  UUID,
} from "@hotel-erp/domain-types";
import { groupBrandKeys } from "./use-group-brands";

/**
 * Group brands — hooks mutation (création / édition / suppression).
 *
 * Pas de validation côté client — le backend répond 422 et le message
 * est propagé via toast (cf. contrat API `CreateGroupBrandInput` /
 * `UpdateGroupBrandInput`).
 *
 * Invalide la liste et le détail après chaque mutation réussie pour
 * que la prochaine visite reparte du serveur.
 */

export function useCreateGroupBrand() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GroupBrand, ApiError, CreateGroupBrandInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      client.setGroup(session?.groupId ?? null);
      const res = await client.group.createBrand(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: groupBrandKeys.all });
      toast.success(`Marque ${data.name} créée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateGroupBrand() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    GroupBrand,
    ApiError,
    { id: UUID; input: UpdateGroupBrandInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      client.setGroup(session?.groupId ?? null);
      const res = await client.group.updateBrand(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: groupBrandKeys.all });
      qc.invalidateQueries({ queryKey: groupBrandKeys.detail(data.id) });
      toast.success(`Marque ${data.name} mise à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteGroupBrand() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      client.setGroup(session?.groupId ?? null);
      await client.group.deleteBrand(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: groupBrandKeys.all });
      toast.success("Marque supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}