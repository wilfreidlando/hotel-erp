"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type { CreateEstablishmentInput, Establishment, UpdateEstablishmentInput } from "@hotel-erp/domain-types";

export function useCreateEstablishment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("establishment.messages");

  return useMutation<Establishment, ApiError, CreateEstablishmentInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createEstablishment(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      toast.success(t("created"));
    },
    onError: (err) => {
      toast.error(err.message);
    },
  });
}

export function useUpdateEstablishment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("establishment.messages");

  return useMutation<
    Establishment,
    ApiError,
    { id: string; input: UpdateEstablishmentInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updateEstablishment(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      toast.success(t("updated"));
    },
    onError: (err) => {
      toast.error(err.message);
    },
  });
}

export function useDeleteEstablishment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("establishment.messages");

  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deleteEstablishment(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(t("deleted"));
    },
    onError: (err) => {
      toast.error(err.message);
    },
  });
}

export function useActivateEstablishment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("establishment.messages");

  return useMutation<Establishment, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.activateEstablishment(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(t("activated"));
    },
    onError: (err) => {
      toast.error(err.message);
    },
  });
}

export function usePauseEstablishment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("establishment.messages");

  return useMutation<Establishment, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.pauseEstablishment(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(t("paused"));
    },
    onError: (err) => {
      toast.error(err.message);
    },
  });
}

export function useArchiveEstablishment() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("establishment.messages");

  return useMutation<Establishment, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.archiveEstablishment(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(t("archived"));
    },
    onError: (err) => {
      toast.error(err.message);
    },
  });
}
