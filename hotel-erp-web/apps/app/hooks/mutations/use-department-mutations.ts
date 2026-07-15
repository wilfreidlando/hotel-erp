"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type { CreateDepartmentInput, Department } from "@hotel-erp/domain-types";

export function useCreateDepartment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("department.messages");
  return useMutation<Department, ApiError, CreateDepartmentInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createDepartment(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.departments.all });
      toast.success(t("created"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdateDepartment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("department.messages");
  return useMutation<Department, ApiError, { id: string; input: Partial<CreateDepartmentInput> }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updateDepartment(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.departments.all });
      qc.invalidateQueries({ queryKey: queryKeys.departments.detail(data.id) });
      toast.success(t("updated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeleteDepartment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("department.messages");
  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deleteDepartment(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.departments.all });
      toast.success(t("deleted"));
    },
    onError: (err) => toast.error(err.message),
  });
}
