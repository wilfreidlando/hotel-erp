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
import type {
  CreateCurrencyInput,
  CreateDocumentSequenceInput,
  CreateDocumentTemplateInput,
  CreateEmailTemplateInput,
  CreatePaymentMethodInput,
  CreatePolicyInput,
  CreateRatePeriodInput,
  CreateRoleThresholdInput,
  CreateTaxInput,
  Currency,
  DocumentSequence,
  DocumentTemplate,
  DocumentType,
  EmailTemplate,
  ListEmailTemplatesArgs,
  ListRatePeriodsArgs,
  PaginatedResult,
  PaymentMethod,
  PaymentMethodType,
  Policy,
  PolicyType,
  RatePeriod,
  RoleThreshold,
  Tax,
  UpdateCurrencyInput,
  UpdateDocumentSequenceInput,
  UpdateDocumentTemplateInput,
  UpdateEmailTemplateInput,
  UpdatePaymentMethodInput,
  UpdatePolicyInput,
  UpdateRatePeriodInput,
  UpdateRoleThresholdInput,
  UpdateTaxInput,
} from "@hotel-erp/domain-types";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";

/**
 * Module 6 — Configuration hooks.
 *
 * Input types come straight from `@hotel-erp/domain-types` and
 * correspond 1-to-1 to the backend `FormRequest` validators. Never
 * hand-roll `Record<string, unknown>` payloads here — that's exactly
 * how the previous Tax double-shape debt was hidden for months.
 *
 * Email templates are wired (backend ready). WhatsApp templates are
 * stubbed — the gateway is not yet wired, the api-client throws
 * `BackendEndpointNotImplementedError` on every call.
 */

// ---- Policies ---------------------------------------------------------

export function usePolicies(type: PolicyType) {
  const { session } = useSessionContext();
  return useQuery<Policy[]>({
    queryKey: ["configuration", "policies", type],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.configuration.listPolicies({ type });
      return res.data;
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export interface UpsertPolicyVars {
  type: PolicyType;
  id?: string;
  input: Omit<CreatePolicyInput, "type">;
}

export function useUpsertPolicy() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Policy, ApiError, UpsertPolicyVars>({
    mutationFn: async ({ type, id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updatePolicy(type, id, input as UpdatePolicyInput)
        : await client.configuration.createPolicy(type, input);
      return res.data;
    },
    onSuccess: (_data, vars) => {
      qc.invalidateQueries({ queryKey: ["configuration", "policies", vars.type] });
      toast.success(vars.id ? "Politique mise à jour" : "Politique créée");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// The var type already strips `establishment_id` (server-resolved).

export function useDeletePolicy() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { type: PolicyType; id: string }>({
    mutationFn: async ({ type, id }) => {
      const client = createApiClient({ session });
      await client.configuration.deletePolicy(type, id);
    },
    onSuccess: (_d, vars) => {
      qc.invalidateQueries({ queryKey: ["configuration", "policies", vars.type] });
      toast.success("Politique supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Document sequences ---------------------------------------------

export function useDocumentSequences() {
  const { session } = useSessionContext();
  return useQuery<DocumentSequence[]>({
    queryKey: ["configuration", "document-sequences"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.configuration.listDocumentSequences();
      return res.data;
    },
    enabled: !!session,
  });
}

export interface UpsertDocumentSequenceVars {
  id?: string;
  input: Omit<CreateDocumentSequenceInput, "establishment_id">;
}

export function useUpsertDocumentSequence() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<DocumentSequence, ApiError, UpsertDocumentSequenceVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateDocumentSequence(id, input as UpdateDocumentSequenceInput)
        : await client.configuration.createDocumentSequence(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "document-sequences"] });
      toast.success("Numérotation mise à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// Note: `CreateDocumentSequenceInput` no longer carries `establishment_id`
// (server-resolved from TenancyContext). Same for the others below.

export function useDeleteDocumentSequence() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteDocumentSequence(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "document-sequences"] });
      toast.success("Numérotation supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Taxes -----------------------------------------------------------

export function useTaxes() {
  const { session } = useSessionContext();
  return useQuery<Tax[]>({
    queryKey: ["configuration", "taxes"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.configuration.listTaxes();
      return res.data;
    },
    enabled: !!session,
  });
}

export interface UpsertTaxVars {
  id?: string;
  input: Omit<CreateTaxInput, "establishment_id">;
}

export function useUpsertTax() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Tax, ApiError, UpsertTaxVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateTax(id, input as UpdateTaxInput)
        : await client.configuration.createTax(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "taxes"] });
      toast.success("Taxe enregistrée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// `CreateTaxInput` is the wire format — `establishment_id` is server-side.

export function useDeleteTax() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteTax(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "taxes"] });
      toast.success("Taxe supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Payment methods -------------------------------------------------

export function usePaymentMethods() {
  const { session } = useSessionContext();
  return useQuery<PaymentMethod[]>({
    queryKey: ["configuration", "payment-methods"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.configuration.listPaymentMethods();
      return res.data;
    },
    enabled: !!session,
  });
}

export interface UpsertPaymentMethodVars {
  id?: string;
  input: Omit<CreatePaymentMethodInput, "establishment_id">;
}

export function useUpsertPaymentMethod() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PaymentMethod, ApiError, UpsertPaymentMethodVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updatePaymentMethod(id, input as UpdatePaymentMethodInput)
        : await client.configuration.createPaymentMethod(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "payment-methods"] });
      toast.success("Moyen de paiement enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ⚠ No `PaymentMethodController` exists — needs backend first (M6 backlog).

export function useDeletePaymentMethod() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deletePaymentMethod(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "payment-methods"] });
      toast.success("Moyen de paiement supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Currencies (Sprint 2 A2) -----------------------------------------

export function useCurrencyList(args?: { is_base?: boolean }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Currency>>({
    queryKey: ["configuration", "currencies", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listCurrencies(args);
    },
    enabled: !!session,
  });
}

export interface UpsertCurrencyVars {
  id?: string;
  input: CreateCurrencyInput;
}

export function useUpsertCurrency() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Currency, ApiError, UpsertCurrencyVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateCurrency(id, input as UpdateCurrencyInput)
        : await client.configuration.createCurrency(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "currencies"] });
      toast.success("Devise enregistrée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteCurrency() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteCurrency(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "currencies"] });
      toast.success("Devise supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Rate periods (Sprint 2 A2) --------------------------------------

export function useRatePeriodList(args?: ListRatePeriodsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<RatePeriod>>({
    queryKey: ["configuration", "rate-periods", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listRatePeriods(args);
    },
    enabled: !!session,
  });
}

export interface UpsertRatePeriodVars {
  id?: string;
  input: CreateRatePeriodInput;
}

export function useUpsertRatePeriod() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RatePeriod, ApiError, UpsertRatePeriodVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateRatePeriod(id, input as UpdateRatePeriodInput)
        : await client.configuration.createRatePeriod(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "rate-periods"] });
      toast.success("Période enregistrée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteRatePeriod() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteRatePeriod(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "rate-periods"] });
      toast.success("Période supprimée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Document templates (Sprint 2 A2) -----------------------------

export function useDocumentTemplateList(args?: { establishment_id?: string }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<DocumentTemplate>>({
    queryKey: ["configuration", "document-templates", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listDocumentTemplates(args);
    },
    enabled: !!session,
  });
}

export interface UpsertDocumentTemplateVars {
  id?: string;
  input: CreateDocumentTemplateInput;
}

export function useUpsertDocumentTemplate() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<DocumentTemplate, ApiError, UpsertDocumentTemplateVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateDocumentTemplate(
            id,
            input as UpdateDocumentTemplateInput,
          )
        : await client.configuration.createDocumentTemplate(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "document-templates"] });
      toast.success("Modèle enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteDocumentTemplate() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteDocumentTemplate(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "document-templates"] });
      toast.success("Modèle supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Role thresholds (Sprint 2 A2) -------------------------------

export function useRoleThresholdList(args?: { establishment_id?: string }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<RoleThreshold>>({
    queryKey: ["configuration", "role-thresholds", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listRoleThresholds(args);
    },
    enabled: !!session,
  });
}

export interface UpsertRoleThresholdVars {
  id?: string;
  input: CreateRoleThresholdInput;
}

export function useUpsertRoleThreshold() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<RoleThreshold, ApiError, UpsertRoleThresholdVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateRoleThreshold(
            id,
            input as UpdateRoleThresholdInput,
          )
        : await client.configuration.createRoleThreshold(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "role-thresholds"] });
      toast.success("Seuil enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteRoleThreshold() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteRoleThreshold(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "role-thresholds"] });
      toast.success("Seuil supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Email templates (M6) ------------------------------------------

export function useEmailTemplateList(args?: ListEmailTemplatesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<EmailTemplate>>({
    queryKey: ["configuration", "email-templates", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listEmailTemplates(args);
    },
    enabled: !!session,
  });
}

export interface UpsertEmailTemplateVars {
  id?: string;
  input: CreateEmailTemplateInput;
}

export function useUpsertEmailTemplate() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<EmailTemplate, ApiError, UpsertEmailTemplateVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateEmailTemplate(
            id,
            input as UpdateEmailTemplateInput,
          )
        : await client.configuration.createEmailTemplate(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "email-templates"] });
      toast.success("Modèle email enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteEmailTemplate() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteEmailTemplate(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "email-templates"] });
      toast.success("Modèle email supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Constants -------------------------------------------------------

export const DOCUMENT_TYPES: DocumentType[] = [
  "invoice",
  "receipt",
  "quote",
  "credit_note",
  "proforma",
  "reservation",
];

export const DOCUMENT_TYPE_LABEL: Record<DocumentType, string> = {
  invoice: "Facture",
  receipt: "Reçu",
  quote: "Devis",
  credit_note: "Avoir",
  proforma: "Proforma",
  reservation: "Réservation",
};

export const PAYMENT_METHOD_TYPES: PaymentMethodType[] = [
  "CASH",
  "CARD",
  "BANK_TRANSFER",
  "CHECK",
  "VOUCHER",
  "ONLINE_GATEWAY",
  "OTHER",
];

export const PAYMENT_METHOD_LABEL: Record<PaymentMethodType, string> = {
  CASH: "Espèces",
  CARD: "Carte",
  BANK_TRANSFER: "Virement",
  CHECK: "Chèque",
  VOUCHER: "Bon / avoir",
  ONLINE_GATEWAY: "Paiement en ligne",
  OTHER: "Autre",
  CITY_LEDGER: "City ledger",
};

// ---- Policy type registry ------------------------------------------

export const POLICY_TYPES: PolicyType[] = [
  "cancellation",
  "guarantee",
  "deposit",
  "no_show",
  "child",
  "extra_bed",
  "smoking",
  "pet",
  "tax",
  "service_fee",
  "city_tax",
  "vat",
];

export const POLICY_LABEL: Record<PolicyType, string> = {
  cancellation: "Politique d'annulation",
  guarantee: "Garantie",
  deposit: "Acompte",
  no_show: "No-show",
  child: "Enfants",
  extra_bed: "Lit supplémentaire",
  smoking: "Tabac",
  pet: "Animaux",
  tax: "Taxe",
  service_fee: "Frais de service",
  city_tax: "Taxe de séjour",
  vat: "TVA",
};
