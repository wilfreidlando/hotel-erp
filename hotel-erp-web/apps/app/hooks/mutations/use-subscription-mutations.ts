"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type {
  CancelSubscriptionInput,
  ChangePlanInput,
  CreateSubscriptionInput,
  CurrentSubscription,
} from "@hotel-erp/domain-types";

export function useSubscribe() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("subscription.plans");
  return useMutation<CurrentSubscription, ApiError, CreateSubscriptionInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.subscribe(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.subscription.all });
      toast.success(t("subscribeSuccess"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useChangePlan() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("subscription.plans");
  return useMutation<CurrentSubscription, ApiError, ChangePlanInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.changePlan(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.subscription.all });
      toast.success(t("changeSuccess"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useCancelSubscription() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("subscription.plans");
  return useMutation<CurrentSubscription, ApiError, CancelSubscriptionInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.cancelSubscription(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.subscription.all });
      toast.success(t("cancelSuccess"));
    },
    onError: (err) => toast.error(err.message),
  });
}
