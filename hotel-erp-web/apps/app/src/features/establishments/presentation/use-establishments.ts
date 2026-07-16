"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useToast } from "@/presentation/primitives";
import { queryKeys } from "@hotel-erp/query";
import { ApiError } from "@hotel-erp/api-client";
import type { PaginatedResult, Establishment, CreateEstablishmentInput } from "@hotel-erp/domain-types";

export interface ListEstablishmentsArgs {
  status?: Establishment["status"];
  search?: string;
  country_code?: string;
  group_id?: string;
  brand_id?: string;
  page?: number;
  per_page?: number;
}

export function useEstablishmentList(args?: ListEstablishmentsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Establishment>>({
    queryKey: queryKeys.establishments.list(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.establishments.listEstablishments(args);
    },
    enabled: !!session,
  });
}

export function useEstablishment(id: string | undefined) {
  const { session } = useSessionContext();
  return useQuery<Establishment | null>({
    queryKey: queryKeys.establishments.detail(id ?? ""),
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.establishments.getEstablishment(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Establishment, ApiError, CreateEstablishmentInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.establishments.createEstablishment(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(`${data.name} créé avec succès.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdateEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Establishment, ApiError, { id: string; input: Partial<CreateEstablishmentInput> }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.updateEstablishment(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      toast.success(`${data.name} mis à jour.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeleteEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.establishments.deleteEstablishment(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success("Établissement supprimé.");
    },
    onError: (err) => toast.error(err.message),
  });
}
