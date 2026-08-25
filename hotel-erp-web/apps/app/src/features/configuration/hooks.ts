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
  CreateSmsTemplateInput,
  CreateTaxInput,
  Currency,
  DocumentSequence,
  DocumentTemplate,
  DocumentType,
  EmailTemplate,
  ListEmailTemplatesArgs,
  ListRatePeriodsArgs,
  ListSmsTemplatesArgs,
  PaginatedResult,
  PaymentMethod,
  Policy,
  PolicyType,
  RatePeriod,
  RoleThreshold,
  SmsTemplate,
  Tax,
  UpdateCurrencyInput,
  UpdateDocumentSequenceInput,
  UpdateDocumentTemplateInput,
  UpdateEmailTemplateInput,
  UpdatePaymentMethodInput,
  UpdatePolicyInput,
  UpdateRatePeriodInput,
  UpdateRoleThresholdInput,
  UpdateSmsTemplateInput,
  UpdateTaxInput,
  UpdateWorkflowConditionsInput,
  UpdateWorkflowStatusInput,
  UpdateWorkflowStepInput,
  Workflow,
  WorkflowStep,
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

// ---- SMS templates -----------------------------------------------------
//
// Chantier 29 — M6-É14 : `SmsTemplateController` porte un CRUD complet
// côté backend (hotfix Sprint HF1ter CONF-T8), jamais exposé côté
// écran malgré un commentaire affirmant que « les modèles SMS ont été
// retirés (aucune passerelle externe configurée) » — faux : l'auteur
// d'un gabarit SMS ne dépend d'aucune passerelle, seul l'envoi réel en
// dépendrait.

export interface UpsertSmsTemplateVars {
  id?: string;
  input: CreateSmsTemplateInput;
}

export function useSmsTemplateList(args?: ListSmsTemplatesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<SmsTemplate>>({
    queryKey: ["configuration", "sms-templates", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listSmsTemplates(args);
    },
    enabled: !!session,
  });
}

export function useUpsertSmsTemplate() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SmsTemplate, ApiError, UpsertSmsTemplateVars>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = id
        ? await client.configuration.updateSmsTemplate(
            id,
            input as UpdateSmsTemplateInput,
          )
        : await client.configuration.createSmsTemplate(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "sms-templates"] });
      toast.success("Modèle SMS enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteSmsTemplate() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.configuration.deleteSmsTemplate(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "sms-templates"] });
      toast.success("Modèle SMS supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// ---- Constants -------------------------------------------------------
//
// Chantier 29 — M6-É10 : la liste précédente (invoice/receipt/quote/
// credit_note/proforma/reservation) ne correspondait à aucune valeur
// acceptée par `DocumentSequenceController` (`in:invoice,credit_note,
// quote,contract,registration_card`) — "receipt"/"proforma" étaient
// rejetés à la création (422), "contract"/"registration_card" (fiche
// de police) étaient inatteignables depuis l'écran malgré des
// séquences valides côté backend.

export const DOCUMENT_TYPES: DocumentType[] = [
  "invoice",
  "credit_note",
  "quote",
  "contract",
  "registration_card",
];

export const DOCUMENT_TYPE_LABEL: Record<DocumentType, string> = {
  invoice: "Facture",
  credit_note: "Avoir",
  quote: "Devis",
  contract: "Contrat",
  registration_card: "Fiche de police",
};

export const RESET_STRATEGY_LABEL: Record<"yearly" | "continuous", string> = {
  yearly: "Annuelle",
  continuous: "Continue",
};

// ---- Policy type registry ------------------------------------------
//
// Chantier 29 — M6-É8 : la liste précédente (deposit/no_show/child/
// extra_bed/smoking/pet/tax/service_fee/city_tax/vat) ne correspondait
// à aucun des 12 types réellement enregistrés dans
// `PolicyController::POLICY_TYPES` — seuls cancellation/guarantee
// coïncidaient (no_show/child/pet différaient même par la casse du
// slug : "no_show" vs "no-show" réel). Chaque appel `GET/POST
// /policies/{type}` pour les 10 autres 404ait silencieusement.
//
// `payment-method` est volontairement exclu de ce registre générique :
// il a son propre écran dédié (`PaymentMethodsTab`, onglet
// « Paiements ») pour éviter de l'afficher deux fois.

export const POLICY_TYPES: PolicyType[] = [
  "cancellation",
  "guarantee",
  "no-show",
  "modification",
  "children",
  "pets",
  "age",
  "early-late",
  "damage-deposit",
  // Chantier 30 (25 août 2026) — M6-É1 : quatre politiques attendues
  // depuis l'origine de la fiche M06, jamais construites jusqu'ici.
  "transfer-suspension",
  "overbooking",
  "group-booking",
  "refund",
  "language",
  "public-holiday",
];

export const POLICY_LABEL: Record<PolicyType, string> = {
  cancellation: "Politique d'annulation",
  guarantee: "Garantie",
  "no-show": "No-show",
  modification: "Modification de réservation",
  children: "Enfants et lits supplémentaires",
  pets: "Animaux",
  age: "Âge minimum",
  "early-late": "Early check-in / late check-out",
  "damage-deposit": "Caution et dommages",
  "transfer-suspension": "Transfert et suspension de séjour",
  overbooking: "Overbooking",
  "group-booking": "Réservations de groupe",
  refund: "Remboursement",
  "payment-method": "Moyens de paiement",
  language: "Langue prise en charge",
  "public-holiday": "Jour férié",
};

/**
 * Indice du champ JSON générique de `PolicySheet` — auparavant câblé
 * en dur sur les seuls champs de « Politique d'annulation » quel que
 * soit le type réellement ouvert (M6-É8, partiellement corrigé).
 * Corrigé le 25 août 2026 en l'étendant aux 13 types.
 */
export const POLICY_EXTRAS_HINT: Record<PolicyType, string> = {
  cancellation: "free_cancellation_hours, penalty_type, penalty_value, is_refundable",
  guarantee: "guarantee_type, amount_value, take_guarantee_after_hours",
  "no-show": "qualification_delay_hours, penalty_type, penalty_value, release_room_for_resale",
  modification: "allow_date_change, allow_room_change, allow_category_change, fee_on_modification, modification_fee, min_hours_before_checkin",
  children: "free_age_threshold, child_age_max, child_rate_percent, max_extra_beds_per_room, extra_bed_cost",
  pets: "pets_allowed, pet_supplement, pet_deposit, max_pets_per_room, max_pet_weight_kg, eligible_categories",
  age: "min_checkin_age, min_sole_occupancy_age, require_guardian_for_minors",
  "early-late": "standard_checkin_time, standard_checkout_time, early_checkin_grace_hours, early_checkin_fee, late_checkout_grace_hours, late_checkout_fee_per_hour, late_checkout_fee_percent",
  "damage-deposit": "standard_deposit, withholding_procedure_days, require_damage_report, photo_evidence_required",
  "transfer-suspension": "allow_cross_establishment_transfer, max_suspension_days, suspension_requires_reason",
  overbooking: "max_overbooking_percent, effective_from, effective_until",
  "group-booking": "min_rooms_for_group_rate, deposit_required_percent, payment_terms_days",
  refund: "processing_delay_days, allowed_refund_methods (liste, ex. [\"original_payment_method\",\"bank_transfer\"])",
  "payment-method": "is_default, display_order, settings",
  language: "is_default, display_order",
  "public-holiday": "date, country_code, is_recurring, surcharge_percent",
};

// ---- Workflows d'approbation (M6/M33) ---------------------------------
//
// Chantier 30 — catalogue fermé : trois workflows seedés à la
// création de l'établissement, jamais créés/supprimés depuis l'écran.
// `useApprovalWorkflows` récupère la liste puis le détail de chacun
// (l'endpoint de liste n'embarque pas les étapes — seul `GET
// workflows/{id}` les charge, `WorkflowDefinitionResource` ne les
// sert que si la relation est explicitement chargée).

export function useApprovalWorkflows() {
  const { session } = useSessionContext();
  return useQuery<Workflow[]>({
    queryKey: ["configuration", "approval-workflows"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const list = await client.configuration.listWorkflows();
      const details = await Promise.all(
        list.data.map((w) => client.configuration.getWorkflow(w.id)),
      );
      return details.map((d) => d.data);
    },
    enabled: !!session,
  });
}

export function useUpdateWorkflowConditions() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Workflow, ApiError, { id: string; input: UpdateWorkflowConditionsInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.configuration.updateWorkflowConditions(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "approval-workflows"] });
      toast.success("Seuil mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateWorkflowStatus() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Workflow, ApiError, { id: string; input: UpdateWorkflowStatusInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.configuration.updateWorkflowStatus(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "approval-workflows"] });
      toast.success("Réglage mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateWorkflowStep() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    WorkflowStep,
    ApiError,
    { workflowId: string; stepId: string; input: UpdateWorkflowStepInput }
  >({
    mutationFn: async ({ workflowId, stepId, input }) => {
      const client = createApiClient({ session });
      const res = await client.configuration.updateWorkflowStep(workflowId, stepId, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["configuration", "approval-workflows"] });
      toast.success("Étape mise à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
