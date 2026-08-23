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
 * Sprint F1-T2 — switched from direct HTTP client to the
 * `useFoliosRepository()` abstraction (ADR-0014 §3.5). In (backoffice)
 * mode the repository wraps the HTTP client; in (terminal) mode it
 * wraps PowerSync, so mutations are queued locally and replayed when
 * the network comes back. Idempotency keys are generated automatically.
 */

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { formatCurrency } from "@/presentation/formatters";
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
import { useFoliosRepository } from "@/application/providers/repository-provider";

export function useFolioList(args?: { reservation_id?: UUID; status?: Folio["status"] }) {
  const repo = useFoliosRepository();
  return useQuery<ApiResponse<Folio[]>>({
    queryKey: queryKeys.folios.list(args),
    queryFn: async (): Promise<ApiResponse<Folio[]>> => {
      const result = await repo.list({
        filter: { ...(args?.reservation_id ? { reservation_id: args.reservation_id } : {}), ...(args?.status ? { status: args.status } : {}) },
      });
      return { data: result.items, meta: { request_id: "" } };
    },
  });
}

export function useFolio(id: UUID | undefined) {
  const repo = useFoliosRepository();
  return useQuery<ApiResponse<Folio> | null>({
    queryKey: queryKeys.folios.detail(id ?? ""),
    queryFn: async (): Promise<ApiResponse<Folio> | null> => {
      if (!id) return null;
      const folio = await repo.findById(id);
      return folio ? { data: folio, meta: { request_id: "" } } : null;
    },
    enabled: !!id,
  });
}

export function useFolioLines(folioId: UUID | undefined) {
  const repo = useFoliosRepository();
  return useQuery<ApiResponse<FolioLine[]>>({
    queryKey: queryKeys.folios.detail(folioId ?? "").concat(["lines"]),
    queryFn: async (): Promise<ApiResponse<FolioLine[]>> => {
      if (!folioId) throw new Error("folioId required");
      const lines = await repo.listLines(folioId);
      return { data: lines, meta: { request_id: "" } };
    },
    enabled: !!folioId,
  });
}

export function usePostFolioCharge(folioId: UUID) {
  const repo = useFoliosRepository();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<FolioLine, ApiError, PostChargeInput>({
    mutationFn: async (input) => {
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      // The repo's input is narrower than the public PostChargeInput —
      // normalise `null` to `undefined` for the optional fields.
      return repo.postCharge({
        ...input,
        folio_id: folioId,
        idempotency_key: idempotencyKey,
        tax_id: input.tax_id ?? undefined,
      });
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(folioId) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.billing.receivables() });
      toast.success(`Charge ${data.description ?? data.label} ajoutée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRecordFolioPayment(folioId: UUID) {
  const repo = useFoliosRepository();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    { balance_cents: number },
    ApiError,
    RecordPaymentInput
  >({
    mutationFn: async (input) => {
      const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
      return repo.recordPayment({
        folio_id: folioId,
        method: input.payment_method_code ?? input.method,
        amount: Number(input.amount),
        currency: input.currency,
        provider_reference: input.provider_reference ?? undefined,
        idempotency_key: idempotencyKey,
      });
    },
    onSuccess: (data, input) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.detail(folioId) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.invalidateQueries({ queryKey: queryKeys.billing.payments() });
      // Chantier 3 (23 août 2026) — `.toFixed(2)` figeait deux
      // décimales en dur (M8-É2/M30-14) : un franc CFA n'a pas de
      // sous-unité. `formatCurrency` dérive le nombre de décimales de
      // la devise réelle via `Intl.NumberFormat`, même mécanisme que
      // `check-out-sheet.tsx`.
      toast.success(
        `Paiement enregistré. Nouveau solde : ${formatCurrency(data.balance_cents / 100, input.currency)}.`,
      );
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useCloseFolio() {
  const repo = useFoliosRepository();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Folio, ApiError, UUID>({
    mutationFn: async (id) => repo.close(id),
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
        toast.error(friendlyApiMessage(err));
      }
    },
  });
}

/**
 * Ouvre un folio supplémentaire sur une réservation (Sprint M3,
 * multi-folios). Écran back-office uniquement (jamais monté côté
 * terminal) : passe directement par l'api-client, sur le modèle de
 * `useFolioAudit` — pas de `useFoliosRepository()` (offline PowerSync)
 * pour un chemin qui ne s'exécute jamais hors-ligne.
 *
 * Remplace un `fetch()` brut vers `/api/v1/folios` trouvé à l'audit
 * (pas d'auth, pas d'en-tête établissement, mauvaise route).
 */
export function useOpenFolio() {
  const { session } = useSessionContextSafe();
  const qc = useQueryClient();
  return useMutation<
    Folio,
    ApiError,
    { reservation_id: UUID; folio_type: "GUEST" | "CITY" | "PERSONAL" | "GROUP"; city_ledger_account_id?: UUID | null }
  >({
    mutationFn: async (input) => {
      if (!session) throw new ApiError(401, { message: "Session requise." });
      const client = createApiClient({ session });
      const res = await client.folios.openFolio(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.folios.list({ reservation_id: data.reservation_id }) });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
    },
  });
}

export function useFolioAudit(folioId: UUID | undefined) {
  const { session } = useSessionContextSafe();
  return useQuery<ApiResponse<AuditLogEntry[]> | null>({
    queryKey: queryKeys.folios.audit(folioId ?? ""),
    queryFn: async () => {
      if (!folioId || !session) return null;
      const client = createApiClient({ session });
      return client.folios.getFolioAudit(folioId);
    },
    enabled: !!session && !!folioId,
  });
}

// Audit needs the session for HTTP — keeping a small import shim here.
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
function useSessionContextSafe() {
  return useSessionContext();
}