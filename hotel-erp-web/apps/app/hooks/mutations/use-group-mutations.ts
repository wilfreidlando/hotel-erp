"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type { CreateGroupInput, Group } from "@hotel-erp/domain-types";

export function useCreateGroup() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("group.messages");
  return useMutation<Group, ApiError, CreateGroupInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createGroup(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.groups.all });
      toast.success(t("created"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdateGroup() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("group.messages");
  return useMutation<Group, ApiError, { id: string; input: Partial<CreateGroupInput> }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updateGroup(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.groups.all });
      qc.invalidateQueries({ queryKey: queryKeys.groups.detail(data.id) });
      toast.success(t("updated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeleteGroup() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("group.messages");
  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deleteGroup(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.groups.all });
      toast.success(t("deleted"));
    },
    onError: (err) => toast.error(err.message),
  });
}
