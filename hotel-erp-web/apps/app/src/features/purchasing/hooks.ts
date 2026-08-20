"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  CreateGoodsReceiptInput,
  CreatePurchaseOrderInput,
  CreatePurchaseRequestInput,
  CreateSupplierInput,
  CreateSupplierInvoiceInput,
  GoodsReceipt,
  ListGoodsReceiptsArgs,
  ListPurchaseOrdersArgs,
  ListPurchaseRequestsArgs,
  ListSuppliersArgs,
  ListSupplierInvoicesArgs,
  PaginatedResult,
  PurchaseOrder,
  PurchaseRequest,
  PurchasingDashboard,
  Supplier,
  SupplierInvoice,
  UUID,
} from "@hotel-erp/domain-types";

// =====================================================================
// Suppliers
// =====================================================================

export function useSuppliers(args?: ListSuppliersArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Supplier>>({
    queryKey: queryKeys.purchasing.suppliers(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listSuppliers(args);
    },
    enabled: !!session,
  });
}

export function useCreateSupplier() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Supplier, ApiError, CreateSupplierInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.createSupplier(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.suppliers() });
      toast.success("Fournisseur créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Purchase requests
// =====================================================================

export function usePurchaseRequests(args?: ListPurchaseRequestsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<PurchaseRequest>>({
    queryKey: queryKeys.purchasing.purchaseRequests(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listPurchaseRequests(args);
    },
    enabled: !!session,
  });
}

export function useCreatePurchaseRequest() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PurchaseRequest, ApiError, CreatePurchaseRequestInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.createPurchaseRequest(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseRequests() });
      toast.success("Demande d'achat créée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useApprovePurchaseRequest() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PurchaseRequest, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.approvePurchaseRequest(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseRequests() });
      toast.success("Demande approuvée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useConvertPurchaseRequestToPo() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PurchaseOrder, ApiError, { requestId: UUID; supplierId: UUID }>({
    mutationFn: async ({ requestId, supplierId }) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.convertPurchaseRequestToPo(requestId, supplierId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseRequests() });
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseOrders() });
      toast.success("Bon de commande créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Purchase orders
// =====================================================================

export function usePurchaseOrders(args?: ListPurchaseOrdersArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<PurchaseOrder>>({
    queryKey: queryKeys.purchasing.purchaseOrders(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listPurchaseOrders(args);
    },
    enabled: !!session,
  });
}

export function useCreatePurchaseOrder() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PurchaseOrder, ApiError, CreatePurchaseOrderInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.createPurchaseOrder(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseOrders() });
      toast.success("Bon de commande créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useApprovePurchaseOrder() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PurchaseOrder, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.approvePurchaseOrder(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseOrders() });
      toast.success("BC approuvé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useSendPurchaseOrder() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<PurchaseOrder, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.sendPurchaseOrder(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseOrders() });
      toast.success("BC envoyé au fournisseur.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Goods receipts
// =====================================================================

export function useGoodsReceipts(args?: ListGoodsReceiptsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<GoodsReceipt>>({
    queryKey: queryKeys.purchasing.goodsReceipts(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listGoodsReceipts(args);
    },
    enabled: !!session,
  });
}

export function useCreateGoodsReceipt() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GoodsReceipt, ApiError, CreateGoodsReceiptInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.createGoodsReceipt(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.goodsReceipts() });
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.purchaseOrders() });
      toast.success("Réception validée. Stock mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Supplier invoices
// =====================================================================

export function useSupplierInvoices(args?: ListSupplierInvoicesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<SupplierInvoice>>({
    queryKey: queryKeys.purchasing.supplierInvoices(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listSupplierInvoices(args);
    },
    enabled: !!session,
  });
}

export function useCreateSupplierInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SupplierInvoice, ApiError, CreateSupplierInvoiceInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.createSupplierInvoice(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.supplierInvoices() });
      toast.success("Facture fournisseur créée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRunThreeWayMatch() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SupplierInvoice, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.runThreeWayMatch(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.supplierInvoices() });
      toast.success("Rapprochement 3-way effectué.");
    },
    onError: (err) => {
      // THREE_WAY_MATCH_FAILED => 409, message is human-readable
      toast.error(friendlyApiMessage(err));
    },
  });
}

export function useApproveSupplierInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SupplierInvoice, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.approveSupplierInvoice(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.supplierInvoices() });
      toast.success("Facture approuvée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function usePaySupplierInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<SupplierInvoice, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.paySupplierInvoice(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.supplierInvoices() });
      toast.success("Facture marquée payée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Dashboard
// =====================================================================

export function usePurchasingDashboard(establishmentId: UUID) {
  const { session } = useSessionContext();
  return useQuery<PurchasingDashboard>({
    queryKey: queryKeys.purchasing.dashboard(establishmentId),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.getDashboard(establishmentId);
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: 30_000,
  });
}

// =====================================================================
// Generic helpers (single-fetchers for pages needing them)
// =====================================================================

export function useSuppliersQuery(args: { establishment_id: UUID; is_active?: boolean }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Supplier>>({
    queryKey: queryKeys.purchasing.suppliers(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listSuppliers(args);
    },
    enabled: !!session,
  });
}

export function useCreateSupplierMutation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Supplier, ApiError, CreateSupplierInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.createSupplier(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.suppliers() });
      toast.success("Fournisseur créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useGoodsReceipt(poId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<GoodsReceipt>>({
    queryKey: [...queryKeys.purchasing.goodsReceipts({}), "po", poId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.purchasing.listGoodsReceipts({ po_id: poId ?? "" } as { po_id: UUID });
    },
    enabled: !!session && !!poId,
  });
}

export function useUpdateSupplierMutation() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Supplier, ApiError, { id: UUID; input: Partial<CreateSupplierInput> }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.purchasing.updateSupplier(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.suppliers() });
      toast.success("Fournisseur mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
