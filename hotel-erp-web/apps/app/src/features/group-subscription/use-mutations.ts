"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { groupSubscriptionKeys } from "./use-group-subscription";
import type { GroupSubscription } from "@hotel-erp/domain-types";

/**
 * Mutations — cycle de vie de la souscription du groupe (GR-É11,
 * 21 août 2026).
 *
 * Les quatre routes existaient déjà côté serveur
 * (`routes/api.group.php:88-93`) et fonctionnaient ; ce qui manquait
 * était (1) le câblage `subscription_id` côté client
 * (`packages/api-client/src/modules/group.ts`, corrigé dans le même
 * lot — `changePlan` envoyait même la mauvaise clé, `plan_id` au lieu
 * de `new_plan_id`) et (2) ces hooks + leur écran. `subscriptionId`
 * vient de `GroupSubscription.id`, déjà disponible via
 * `useGroupSubscription()`.
 */
function invalidate(client: ReturnType<typeof useQueryClient>) {
  client.invalidateQueries({ queryKey: groupSubscriptionKeys.detail() });
}

export function useChangeGroupPlan() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    GroupSubscription,
    ApiError,
    { subscriptionId: string; newPlanId: string }
  >({
    mutationFn: async ({ subscriptionId, newPlanId }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.changePlan(subscriptionId, newPlanId);
      return res.data;
    },
    onSuccess: () => {
      invalidate(qc);
      toast.success("Le changement de plan a été enregistré.");
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useSuspendGroupSubscription() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    GroupSubscription,
    ApiError,
    { subscriptionId: string; reason: string }
  >({
    mutationFn: async ({ subscriptionId, reason }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.suspendSubscription(subscriptionId, reason);
      return res.data;
    },
    onSuccess: () => {
      invalidate(qc);
      toast.success("La souscription a été suspendue.");
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useReactivateGroupSubscription() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GroupSubscription, ApiError, { subscriptionId: string }>({
    mutationFn: async ({ subscriptionId }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.reactivateSubscription(subscriptionId);
      return res.data;
    },
    onSuccess: () => {
      invalidate(qc);
      toast.success("La souscription a été réactivée.");
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useCancelGroupSubscription() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    GroupSubscription,
    ApiError,
    { subscriptionId: string; reason?: string }
  >({
    mutationFn: async ({ subscriptionId, reason }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.cancelSubscription(subscriptionId, reason);
      return res.data;
    },
    onSuccess: () => {
      invalidate(qc);
      toast.success("La souscription a été résiliée.");
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}
