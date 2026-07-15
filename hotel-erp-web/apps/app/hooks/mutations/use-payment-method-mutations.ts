"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type {
  CreatePaymentMethodInput,
  PaymentMethod,
  UpdatePaymentMethodInput,
} from "@hotel-erp/domain-types";

export function useCreatePaymentMethod() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<PaymentMethod, ApiError, CreatePaymentMethodInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createPaymentMethod(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.paymentMethods.all });
      toast.success(t("paymentMethodCreated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdatePaymentMethod() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<PaymentMethod, ApiError, { id: string; input: UpdatePaymentMethodInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updatePaymentMethod(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.paymentMethods.all });
      toast.success(t("paymentMethodUpdated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeletePaymentMethod() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deletePaymentMethod(id);
      return { id: res.data.id };
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.paymentMethods.all });
      toast.success(t("paymentMethodDeleted"));
    },
    onError: (err) => toast.error(err.message),
  });
}
