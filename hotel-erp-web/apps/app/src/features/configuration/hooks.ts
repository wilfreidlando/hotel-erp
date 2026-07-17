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
  CreateDocumentSequenceInput,
  CreatePaymentMethodInput,
  CreatePolicyInput,
  CreateTaxInput,
  DocumentSequence,
  DocumentType,
  PaymentMethod,
  PaymentMethodType,
  Policy,
  PolicyType,
  Tax,
  UpdateDocumentSequenceInput,
  UpdatePaymentMethodInput,
  UpdatePolicyInput,
  UpdateTaxInput,
} from "@hotel-erp/domain-types";
import { useToast } from "@/presentation/primitives";

/**
 * Module 6 — Configuration hooks.
 *
 * Input types come straight from `@hotel-erp/domain-types` and
 * correspond 1-to-1 to the backend `FormRequest` validators. Never
 * hand-roll `Record<string, unknown>` payloads here — that's exactly
 * how the previous Tax double-shape debt was hidden for months.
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
    onError: (err) => toast.error(err.message),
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
  "cash",
  "card",
  "transfer",
  "cheque",
  "voucher",
  "other",
];

export const PAYMENT_METHOD_LABEL: Record<PaymentMethodType, string> = {
  cash: "Espèces",
  card: "Carte",
  transfer: "Virement",
  cheque: "Chèque",
  voucher: "Bon / avoir",
  other: "Autre",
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
