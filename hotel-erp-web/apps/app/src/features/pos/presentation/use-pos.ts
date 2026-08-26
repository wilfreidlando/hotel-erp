"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useReverbChannel } from "@/application/realtime/reverb-provider";
import { queryKeys } from "@hotel-erp/query";
import type {
  AddPosLineInput,
  CreatePosItemInput,
  CreatePosTableInput,
  KitchenTicket,
  ListPosItemsArgs,
  ListPosSalesArgs,
  ListPosTablesArgs,
  OpenPosSaleInput,
  PaginatedResult,
  PosItem,
  PosSale,
  PosTable,
  SettlePosSaleInput,
  UpdatePosLineInput,
  UUID,
} from "@hotel-erp/domain-types";

// =====================================================================
// Floor plan / tables
// =====================================================================

export function usePosTables(args?: ListPosTablesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<PosTable>>({
    queryKey: queryKeys.pos.tables(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.pos.listTables(args);
    },
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback; primary updates via Reverb (table.status.changed)
  });
}

export function useCreatePosTable() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosTable, ApiError, CreatePosTableInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.pos.createTable(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.tables() });
      toast.success("Table créée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Items catalog
// =====================================================================

export function usePosItems(args?: ListPosItemsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<PosItem>>({
    queryKey: queryKeys.pos.items(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.pos.listItems(args);
    },
    enabled: !!session,
  });
}

export function useCreatePosItem() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosItem, ApiError, CreatePosItemInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.pos.createItem(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.items() });
      toast.success(`Article ${data.name} ajouté au catalogue.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Sales (multivente)
// =====================================================================

export function usePosSales(args?: ListPosSalesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<PosSale>>({
    queryKey: queryKeys.pos.sales(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.pos.listSales(args);
    },
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback; primary updates via Reverb (pos.sale.created/settled)
  });
}

export function useOpenPosSale() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, OpenPosSaleInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.pos.openSale(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      qc.invalidateQueries({ queryKey: queryKeys.pos.tables() });
      toast.success(`Vente ${data.number} ouverte.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useAddPosLine() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, AddPosLineInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.pos.addLine(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      toast.success("Article ajouté à la vente.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdatePosLine() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, { lineId: UUID; input: UpdatePosLineInput }>({
    mutationFn: async ({ lineId, input }) => {
      const client = createApiClient({ session });
      const res = await client.pos.updateLine(lineId, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      toast.success("Article modifié.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useVoidPosLine() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, { lineId: UUID; reason: string }>({
    mutationFn: async ({ lineId, reason }) => {
      const client = createApiClient({ session });
      const res = await client.pos.voidLine(lineId, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      toast.success("Article annulé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useSendPosLineToKitchen() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, { saleId: UUID; lineId: UUID }>({
    mutationFn: async ({ saleId, lineId }) => {
      const client = createApiClient({ session });
      const res = await client.pos.sendLineToKitchen(saleId, lineId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      qc.invalidateQueries({ queryKey: queryKeys.pos.kitchen });
      toast.success("Commande envoyée en cuisine.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useMarkLineServed() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, { saleId: UUID; lineId: UUID }>({
    mutationFn: async ({ saleId, lineId }) => {
      const client = createApiClient({ session });
      const res = await client.pos.markLineServed(saleId, lineId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      qc.invalidateQueries({ queryKey: queryKeys.pos.kitchen });
    },
    onError: (err) => {
      const toast = useToast();
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useSettlePosSale() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, SettlePosSaleInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.pos.settleSale(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      qc.invalidateQueries({ queryKey: queryKeys.pos.tables() });
      toast.success(`Vente ${data.number} encaissée (${data.total} ${data.currency}).`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useTransferPosSaleToFolio() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PosSale, ApiError, UUID>({
    mutationFn: async (saleId) => {
      const client = createApiClient({ session });
      const res = await client.pos.transferSaleToFolio(saleId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.sales() });
      qc.invalidateQueries({ queryKey: queryKeys.pos.tables() });
      qc.invalidateQueries({ queryKey: queryKeys.billing.payments() });
      toast.success("Vente reportée sur le folio du client.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Kitchen Display System
// =====================================================================

export function useKitchenTickets(station?: string) {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? null;
  const qc = useQueryClient();
  // F4-T5 — primary updates via Reverb (kitchen.line.* events), polling
  // is the fallback. 5s is wasteful — drop to 30s and trust the events.
  useReverbChannel(`private-establishment.*`, {
    "kitchen.line.bumped": () => {
      qc.invalidateQueries({ queryKey: ["pos", "kitchen", station ?? "all"] });
    },
    "kitchen.line.prepared": () => {
      qc.invalidateQueries({ queryKey: ["pos", "kitchen", station ?? "all"] });
    },
    "kitchen.line.served": () => {
      qc.invalidateQueries({ queryKey: ["pos", "kitchen", station ?? "all"] });
    },
  });
  return useQuery<PaginatedResult<KitchenTicket>>({
    queryKey: ["pos", "kitchen", station ?? "all"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.pos.listKitchenTickets(station, establishmentId as UUID);
    },
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback only; primary updates via Reverb
  });
}

export function useMarkTicketReady() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  // TODO(backend): wire a `/kitchen/tickets/{id}/ready` endpoint. For
  // now we surface a clear error to avoid silent 404s.
  return useMutation<KitchenTicket, ApiError, UUID>({
    mutationFn: async (): Promise<KitchenTicket> => {
      throw new Error(
        "Marquer un ticket prêt n'est pas encore implémenté côté backend.",
      );
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.pos.kitchen });
      toast.success("Ticket marqué prêt.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
