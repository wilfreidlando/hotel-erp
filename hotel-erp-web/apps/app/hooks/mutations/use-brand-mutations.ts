"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type { CreateBrandInput, Brand } from "@hotel-erp/domain-types";

export function useCreateBrand() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("brand.messages");
  return useMutation<Brand, ApiError, CreateBrandInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createBrand(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.brands.all });
      toast.success(t("created"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdateBrand() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("brand.messages");
  return useMutation<Brand, ApiError, { id: string; input: Partial<CreateBrandInput> }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updateBrand(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.brands.all });
      qc.invalidateQueries({ queryKey: queryKeys.brands.detail(data.id) });
      toast.success(t("updated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeleteBrand() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("brand.messages");
  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deleteBrand(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.brands.all });
      toast.success(t("deleted"));
    },
    onError: (err) => toast.error(err.message),
  });
}
