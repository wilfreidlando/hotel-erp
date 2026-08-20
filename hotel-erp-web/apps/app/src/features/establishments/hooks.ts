"use client";

import {
  useQuery,
  useMutation,
  useQueryClient,
  keepPreviousData,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  Brand,
  CreateBrandInput,
  CreateEstablishmentInput,
  CreateGroupInput,
  Establishment,
  Group,
  PaginatedResult,
  UpdateBrandInput,
  UpdateEstablishmentInput,
  UpdateGroupInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { AddHotelToGroupResult } from "@hotel-erp/api-client";

/**
 * Module 1 — Establishment hierarchy hooks.
 *
 * Owner of every query / mutation for groups, brands and establishments,
 * regardless of who consumes them (backoffice Admin or platform
 * Super Admin). Routing is enforced server-side — the platform-admin
 * check happens in the backend GroupPolicy / BrandPolicy, never here.
 *
 * Previously split across `features/platform/tenants/use-establishments.ts`
 * and `features/establishments/presentation/use-establishments.ts`,
 * which forced `/establishments` to import from a platform-scoped
 * path. Consolidated here as part of the debt-reduction pass (ADR-0024).
 */

// ---- Groups ------------------------------------------------------------

export interface ListGroupArgs {
  status?: string;
}

export function useGroupList(args?: ListGroupArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Group>>({
    queryKey: queryKeys.establishments.list({ scope: "groups", ...args }),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.establishments.listGroups(args);
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function useGroup(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<Group | null>({
    queryKey: queryKeys.establishments.detail(id ?? ""),
    queryFn: async (): Promise<Group | null> => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.establishments.getGroup(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateGroup() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Group, ApiError, CreateGroupInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.establishments.createGroup(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(`Groupe ${data.name} créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateGroup() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Group, ApiError, { id: UUID; input: UpdateGroupInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.updateGroup(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      toast.success(`Groupe ${data.name} mis à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteGroup() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.establishments.deleteGroup(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success("Groupe supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Brands ------------------------------------------------------------

export interface ListBrandArgs {
  group_id?: UUID;
  status?: string;
}

export function useBrandList(args?: ListBrandArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Brand>>({
    queryKey: queryKeys.establishments.list({ scope: "brands", ...args }),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.establishments.listBrands(args);
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function useBrand(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<Brand | null>({
    queryKey: queryKeys.establishments.detail(id ?? ""),
    queryFn: async (): Promise<Brand | null> => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.establishments.getBrand(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateBrand() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Brand, ApiError, CreateBrandInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.establishments.createBrand(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success(`Enseigne ${data.name} créée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateBrand() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Brand, ApiError, { id: UUID; input: UpdateBrandInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.updateBrand(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      qc.invalidateQueries({ queryKey: queryKeys.establishments.detail(data.id) });
      toast.success(`Enseigne ${data.name} mise à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteBrand() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.establishments.deleteBrand(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success("Enseigne supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Establishments ----------------------------------------------------

export interface ListEstablishmentArgs {
  status?: Establishment["status"];
  search?: string;
  country_code?: string;
  group_id?: UUID;
  brand_id?: UUID;
}

export function useEstablishmentList(args?: ListEstablishmentArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Establishment>>({
    queryKey: queryKeys.establishments.list({
      scope: "establishments",
      ...args,
    }),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.establishments.listEstablishments(args);
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function useEstablishment(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<Establishment | null>({
    queryKey: queryKeys.establishments.detail(id ?? ""),
    queryFn: async (): Promise<Establishment | null> => {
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Add a hotel to the current group (Sprint 6B-1.1).
 *
 * Wraps the chain-friendly backend endpoint
 * `POST /establishments/add-hotel` that creates the establishment
 * AND a trial subscription in one shot. Used by the
 * `+ Ajouter un hôtel` button on the establishments page and by
 * the onboarding wizard's "Add another hotel" step.
 */
export function useAddHotelToGroup() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    AddHotelToGroupResult,
    ApiError,
    {
      group_id: UUID;
      name: string;
      country_code: string;
      currency: string;
      plan_code?: "starter" | "professional" | "enterprise" | null;
      legal_name?: string | null;
      tax_id?: string | null;
      timezone?: string | null;
      star_rating?: number | null;
      category?: string | null;
      brand_id?: UUID | null;
    }
  >({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.establishments.addHotelToGroup(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      qc.invalidateQueries({ queryKey: ["establishments", "list"] });
      const trial = data.subscription.trial_ends_at;
      const days = data.plan.trial_days;
      toast.success(
        `${data.establishment.name} créé · ${days} jours d'essai${trial ? ` (jusqu'au ${trial.slice(0, 10)})` : ""}`,
      );
    },
    onError: (err) => {
      if (err.code === "PLAN_LIMIT_REACHED") {
        toast.error(
          "Limite de votre plan atteinte. Passez au plan supérieur pour ajouter un hôtel.",
        );
        return;
      }
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useUpdateEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Establishment,
    ApiError,
    { id: UUID; input: UpdateEstablishmentInput }
  >({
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
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteEstablishment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.establishments.deleteEstablishment(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.establishments.all });
      toast.success("Établissement supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
