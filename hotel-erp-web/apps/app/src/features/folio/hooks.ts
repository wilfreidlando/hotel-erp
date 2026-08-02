"use client";

/**
 * TanStack Query hooks for the Folio aggregate.
 *
 * Sprint F3-T2 — exposes the 5 critical folio operations:
 *   - listFolios / getFolio / getFolioLines : read paths
 *   - postFolioCharge : manual charge posting (minibar, spa, etc.)
 *   - recordFolioPayment : register a payment
 *   - closeFolio : close the folio (only if balance_cents = 0)
 *
 * The mutation hooks invalidate the folios + reservations + billing
 * queries so the UI re-renders after each operation.
 */

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import { useToast } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { queryKeys } from "@hotel-erp/query";
import { ApiError } from "@hotel-erp/api-client";
import type {
  ApiResponse,
  AuditLogEntry,
  Folio,
  FolioLine,
  PostChargeInput,
  RecordPaymentInput,
  UUID,
} from "@hotel-erp/domain-types";

export function useFolioList(args?: { reservation_id?: UUID; status?: Folio["status"] }) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<Folio[]>>({
    queryKey: queryKeys.folios.list(args),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.folios.listFolios(args);
    },
    enabled: !!session,
  });
}

export function useFolio(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<Folio> | null>({
    queryKey: queryKeys.folios.detail(id ?? ""),
    queryFn: async () => {
      if (!id) return null;
      const client = createApiClient({ session });
      return client.folios.getFolio(id);
    },
    enabled: !!session && !!id,
  });
}

export function useFolioLines(folioId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<FolioLine[]>>{
    queryKey: queryKeys.folios.detail(folioId ?? "").concat(["lines"]),
    queryFn: async () => {
      if (!folioId) throw new Error("folioId required");
      const client = createApiClient({ session });
      return client.folios.getFolioLines(folioId);
    },
    enabled: !!session && !!folioId,
  });
}

export function usePostFolioCharge(folioId: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<FolioLine, ApiError, PostChargeInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      // F2-T1 — idempotency automatique
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      return client.folios.postCharge(folioId, { ...input, idempotency_key: idempotencyKey });
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(folioId) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.billing.receivables() });
      toast.success(`Charge ${data.description} ajoutée.`);
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useRecordFolioPayment(folioId: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    { folio_id: UUID; balance_cents: number },
    ApiError,
    RecordPaymentInput
  >({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      return client.folios.recordPayment(folioId, { ...input, idempotency_key: idempotencyKey });
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(folioId) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.billing.payments() });
      toast.success(
        `Paiement enregistré. Nouveau solde : ${(data.balance_cents / 100).toFixed(2)} ${input.currency}.`,
      );
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useCloseFolio() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Folio, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.folios.closeFolio(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.billing.invoices() });
      toast.success(`Folio ${data.id} soldé.`);
    },
    onError: (err) => {
      // M2-T4 — backend returns 409 FOLIO_NOT_BALANCED if balance != 0
      if (err.code === "FOLIO_NOT_BALANCED") {
        toast.error("Le folio n'est pas soldé. Encaissez les paiements restants d'abord.");
      } else {
        toast.error(err.message);
      }
    },
  });
}

export function useFolioAudit(folioId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<AuditLogEntry[]> | null>({
    queryKey: queryKeys.folios.audit(folioId ?? ""),
    queryFn: async () => {
      if (!folioId) return null;
      const client = createApiClient({ session });
      return client.folios.getFolioAudit(folioId);
    },
    enabled: !!session && !!folioId,
  });
}