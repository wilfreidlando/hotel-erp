"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  CreateFloorPriceInput,
  CreatePromoCodeInput,
  CreateRatePeriodInput,
  CreateRatePlanInput,
  CreateTaxInput,
  CreateYieldRuleInput,
  FloorPrice,
  ListFloorPricesArgs,
  ListPromoCodesArgs,
  ListRatePeriodsArgs,
  ListRatePlansArgs,
  ListTaxesArgs,
  ListYieldRulesArgs,
  PromoCode,
  RatePeriod,
  RatePlan,
  Tax,
  UpdateRatePeriodInput,
  UpdateRatePlanInput,
  UpdateTaxInput,
  YieldRule,
  UUID,
  PaginatedResult,
} from "@hotel-erp/domain-types";
import { queryKeys } from "@hotel-erp/query";

// =====================================================================
// Rate Plans (Module 8)
// =====================================================================

export function useRatePlanList(args?: ListRatePlansArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<RatePlan>>({
    queryKey: queryKeys.ratePlans.list(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.list(args);
    },
    enabled: !!session,
  });
}

export function useRatePlan(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<RatePlan | null>({
    queryKey: ["rate-plans", "detail", id],
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.ratePlans.get(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateRatePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePlan, ApiError, CreateRatePlanInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.create(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["rate-plans", "list"] });
      toast.success(`Plan tarifaire ${data.name} créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateRatePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePlan, ApiError, { id: UUID; input: UpdateRatePlanInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.update(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["rate-plans", "list"] });
      qc.invalidateQueries({ queryKey: ["rate-plans", "detail", data.id] });
      toast.success(`Plan ${data.name} mis à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteRatePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.ratePlans.delete(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["rate-plans", "list"] });
      toast.success("Plan tarifaire supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/** M8-2/M8-20 (D-078) — refuse si les deux politiques ne sont pas rattachées. */
export function usePublishRatePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePlan, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.publish(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["rate-plans", "list"] });
      qc.invalidateQueries({ queryKey: ["rate-plans", "detail", data.id] });
      toast.success(`Plan ${data.name} publié — visible à la vente.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err, "la publication du plan tarifaire")),
  });
}

/** M8-20 (D-078) — retire le tarif de la vente sans le supprimer. */
export function useArchiveRatePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePlan, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.archive(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["rate-plans", "list"] });
      qc.invalidateQueries({ queryKey: ["rate-plans", "detail", data.id] });
      toast.success(`Plan ${data.name} archivé — retiré de la vente.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Chantier 30 — seul chemin retour d'un tarif archivé (archivé →
 * brouillon). Republier ensuite repasse par `usePublishRatePlan`, qui
 * revérifie les deux politiques obligatoires.
 */
export function useRestoreRatePlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePlan, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.restore(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["rate-plans", "list"] });
      qc.invalidateQueries({ queryKey: ["rate-plans", "detail", data.id] });
      toast.success(`Plan ${data.name} remis en brouillon.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Rate Periods
// =====================================================================

export function useRatePeriodList(args?: ListRatePeriodsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<RatePeriod>>({
    queryKey: ["rate-periods", "list", args],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.listRatePeriods(args);
    },
    enabled: !!session,
  });
}

export function useCreateRatePeriod() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePeriod, ApiError, CreateRatePeriodInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.createRatePeriod(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["rate-periods", "list"] });
      toast.success("Période tarifaire créée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteRatePeriod() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.ratePlans.deleteRatePeriod(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["rate-periods", "list"] });
      toast.success("Période supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Taxes
// =====================================================================

export function useTaxList(args?: ListTaxesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Tax>>({
    queryKey: ["taxes", "list", args],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.listTaxes(args);
    },
    enabled: !!session,
  });
}

export function useCreateTax() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Tax, ApiError, CreateTaxInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.createTax(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["taxes", "list"] });
      toast.success("Taxe créée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteTax() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.ratePlans.deleteTax(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["taxes", "list"] });
      toast.success("Taxe supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Promo codes
// =====================================================================

export function usePromoCodeList(args?: ListPromoCodesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<PromoCode>>({
    queryKey: ["promo-codes", "list", args],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.listPromoCodes(args);
    },
    enabled: !!session,
  });
}

export function useCreatePromoCode() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PromoCode, ApiError, CreatePromoCodeInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.createPromoCode(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["promo-codes", "list"] });
      toast.success(`Code promo ${data.code} créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeletePromoCode() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.ratePlans.deletePromoCode(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["promo-codes", "list"] });
      toast.success("Code promo supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Yield rules
// =====================================================================

export function useYieldRuleList(args?: ListYieldRulesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<YieldRule>>({
    queryKey: ["yield-rules", "list", args],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.listYieldRules(args);
    },
    enabled: !!session,
  });
}

export function useCreateYieldRule() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<YieldRule, ApiError, CreateYieldRuleInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.createYieldRule(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["yield-rules", "list"] });
      toast.success("Règle de yield créée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteYieldRule() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.ratePlans.deleteYieldRule(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["yield-rules", "list"] });
      toast.success("Règle supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Prix plancher (M8-5/D-077)
// =====================================================================

export function useFloorPriceList(args?: ListFloorPricesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<FloorPrice>>({
    queryKey: ["floor-prices", "list", args],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.listFloorPrices(args);
    },
    enabled: !!session,
  });
}

export function useCreateFloorPrice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<FloorPrice, ApiError, CreateFloorPriceInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.ratePlans.createFloorPrice(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["floor-prices", "list"] });
      toast.success("Prix plancher enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err, "l'enregistrement du prix plancher")),
  });
}

export function useDeleteFloorPrice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.ratePlans.deleteFloorPrice(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["floor-prices", "list"] });
      toast.success("Prix plancher supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
