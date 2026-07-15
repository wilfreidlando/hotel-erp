"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type {
  CreatePolicyInput,
  Policy,
  PolicyType,
  UpdatePolicyInput,
} from "@hotel-erp/domain-types";

export function useCreatePolicy(type: PolicyType) {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<Policy, ApiError, Omit<CreatePolicyInput, "type">>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createPolicy(type, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.policies.all });
      toast.success(t("policyCreated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdatePolicy(type: PolicyType) {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<Policy, ApiError, { id: string; input: UpdatePolicyInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updatePolicy(type, id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.policies.all });
      qc.invalidateQueries({ queryKey: queryKeys.policies.detail(type, data.id) });
      toast.success(t("policyUpdated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeletePolicy(type: PolicyType) {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deletePolicy(type, id);
      return { id: res.data.id };
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.policies.all });
      toast.success(t("policyDeleted"));
    },
    onError: (err) => toast.error(err.message),
  });
}
