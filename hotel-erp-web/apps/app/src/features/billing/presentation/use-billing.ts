"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { queryKeys } from "@hotel-erp/query";
import type {
  CashSession,
  CityLedgerAccount,
  CreateCreditNoteInput,
  CreateInvoiceInput,
  CreatePaymentInput,
  Invoice,
  ListCityLedgerArgs,
  ListInvoicesArgs,
  ListPaymentsArgs,
  ListReceivablesArgs,
  OpenCashSessionInput,
  CloseCashSessionInput,
  PaginatedResult,
  Payment,
  Receivable,
  UUID,
} from "@hotel-erp/domain-types";

// =====================================================================
// Invoices
// =====================================================================

export function useInvoiceList(args?: ListInvoicesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Invoice>>({
    queryKey: queryKeys.billing.invoices(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.billing.listInvoices(args);
    },
    enabled: !!session,
  });
}

export function useInvoice(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<Invoice | null>({
    queryKey: ["billing", "invoice", id],
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.billing.getInvoice(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Invoice, ApiError, CreateInvoiceInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.billing.createInvoice(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.invoices() });
      qc.invalidateQueries({ queryKey: ["billing", "invoice", data.id] });
      toast.success(`Facture ${data.number} créée.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useIssueInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Invoice, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.billing.issueInvoice(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.invoices() });
      qc.invalidateQueries({ queryKey: ["billing", "invoice", data.id] });
      toast.success(`Facture ${data.number} émise.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useCancelInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Invoice, ApiError, { id: UUID; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.billing.cancelInvoice(id, reason);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.invoices() });
      qc.invalidateQueries({ queryKey: ["billing", "invoice", data.id] });
      toast.success(`Facture ${data.number} annulée.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

// =====================================================================
// Credit notes
// =====================================================================

export function useCreateCreditNote() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<unknown, ApiError, CreateCreditNoteInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.billing.createCreditNote(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.invoices() });
      toast.success("Avoir émis.");
    },
    onError: (err) => toast.error(err.message),
  });
}

// =====================================================================
// Payments
// =====================================================================

export function usePaymentList(args?: ListPaymentsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Payment>>({
    queryKey: queryKeys.billing.payments(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.billing.listPayments(args);
    },
    enabled: !!session,
  });
}

export function useCreatePayment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Payment, ApiError, CreatePaymentInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.billing.createPayment(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.payments() });
      if (data.invoice_id) qc.invalidateQueries({ queryKey: ["billing", "invoice", data.invoice_id] });
      // F2-T2 — invalidate folio queries so the updated balance appears
      if (data.folio_id) {
        qc.invalidateQueries({ queryKey: queryKeys.folios.all });
        qc.invalidateQueries({ queryKey: ["billing", "receivables"] });
      }
      toast.success(`Paiement de ${data.amount} ${data.currency} enregistré.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useRefundPayment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Payment, ApiError, { id: UUID; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.billing.refundPayment(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.payments() });
      toast.success("Remboursement effectué.");
    },
    onError: (err) => toast.error(err.message),
  });
}

// =====================================================================
// Receivables (créances)
// =====================================================================

export function useReceivableList(args?: ListReceivablesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Receivable>>({
    queryKey: queryKeys.billing.receivables(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.billing.listReceivables(args);
    },
    enabled: !!session,
  });
}

export function useSendReminder() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Receivable, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.billing.sendReminder(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.receivables() });
      toast.success("Relance envoyée.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useWriteOff() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Receivable, ApiError, { id: UUID; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.billing.writeOff(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.billing.receivables() });
      toast.success("Créance passée en perte.");
    },
    onError: (err) => toast.error(err.message),
  });
}

// =====================================================================
// City ledger
// =====================================================================

export function useCityLedgerList(args?: ListCityLedgerArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<CityLedgerAccount>>({
    queryKey: queryKeys.billing.cityLedger(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.billing.listCityLedger(args);
    },
    enabled: !!session,
  });
}

// =====================================================================
// Cash session
// =====================================================================

export function useCurrentCashSession(establishmentId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<CashSession | null>({
    queryKey: ["cash", "current", establishmentId],
    queryFn: async () => {
      if (!establishmentId) return null;
      const client = createApiClient({ session });
      const res = await client.billing.getCurrentCashSession(establishmentId);
      return res.data;
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: 30_000,
  });
}

export function useOpenCashSession() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CashSession, ApiError, OpenCashSessionInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.billing.openCashSession(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["cash", "current"] });
      toast.success("Caisse ouverte.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useCloseCashSession() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<CashSession, ApiError, { id: UUID; input: CloseCashSessionInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.billing.closeCashSession(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["cash", "current"] });
      toast.success("Caisse clôturée.");
    },
    onError: (err) => toast.error(err.message),
  });
}
