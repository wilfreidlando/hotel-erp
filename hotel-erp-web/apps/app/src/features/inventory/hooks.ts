"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  CreateInventoryCountInput,
  CreateStockItemInput,
  CreateStockTransferInput,
  CreateStockWarehouseInput,
  InventoryCount,
  InventoryDashboard,
  InventoryValuation,
  ListStockItemsArgs,
  ListStockWarehousesArgs,
  PaginatedResult,
  RecordStockMovementInput,
  SaveInventoryCountLinesInput,
  StockItem,
  StockLevel,
  StockMovement,
  StockTransfer,
  StockWarehouse,
  UUID,
} from "@hotel-erp/domain-types";

// =====================================================================
// Warehouses
// =====================================================================

export function useStockWarehouses(args?: ListStockWarehousesArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockWarehouse>>({
    queryKey: queryKeys.inventory.warehouses(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listWarehouses(args);
    },
    enabled: !!session,
  });
}

export function useCreateStockWarehouse() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockWarehouse, ApiError, CreateStockWarehouseInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.createWarehouse(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.warehouses() });
      toast.success("Entrepôt créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Items
// =====================================================================

export function useStockItems(args?: ListStockItemsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockItem>>({
    queryKey: queryKeys.inventory.items(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItems(args);
    },
    enabled: !!session,
  });
}

export function useStockItemLevels(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockLevel>>({
    queryKey: queryKeys.inventory.movements(id),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getItemLevels(id);
    },
    enabled: !!session && !!id,
  });
}

export function useStockItemMovements(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockMovement>>({
    queryKey: [...queryKeys.inventory.movements(id), "list"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getItemMovements(id);
    },
    enabled: !!session && !!id,
  });
}

export function useCreateStockItem() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockItem, ApiError, CreateStockItemInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.createItem(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      toast.success(`Article ${data.name} ajouté au catalogue.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Movements
// =====================================================================

export function useRecordStockMovement() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockMovement, ApiError, RecordStockMovementInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.recordMovement(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: [...queryKeys.inventory.all] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      toast.success("Mouvement de stock enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Transfers
// =====================================================================

export function useStockTransfers(establishmentId: UUID) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockTransfer>>({
    queryKey: queryKeys.inventory.transfers({ establishment_id: establishmentId }),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listTransfers(establishmentId);
    },
    enabled: !!session && !!establishmentId,
  });
}

export function useCreateStockTransfer() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockTransfer, ApiError, CreateStockTransferInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.createTransfer(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.transfers() });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      toast.success("Transfert effectué.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Inventory counts
// =====================================================================

export function useInventoryCounts(establishmentId: UUID) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<InventoryCount>>({
    queryKey: queryKeys.inventory.inventoryCounts({ establishment_id: establishmentId }),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listInventoryCounts(establishmentId);
    },
    enabled: !!session && !!establishmentId,
  });
}

export function useCreateInventoryCount() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<InventoryCount, ApiError, CreateInventoryCountInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.createInventoryCount(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.inventoryCounts() });
      toast.success("Session d'inventaire démarrée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useSaveInventoryCountLines(countId: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<InventoryCount, ApiError, SaveInventoryCountLinesInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.saveInventoryCountLines(countId, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.inventoryCounts() });
      toast.success("Lignes d'inventaire enregistrées.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useValidateInventoryCount() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<InventoryCount, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.inventory.validateInventoryCount(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.inventoryCounts() });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      toast.success("Inventaire validé. Stock recalé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Dashboard
// =====================================================================

export function useInventoryDashboard(establishmentId: UUID) {
  const { session } = useSessionContext();
  return useQuery<InventoryDashboard>({
    queryKey: queryKeys.inventory.dashboard(establishmentId),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getDashboard(establishmentId);
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: 30_000,
  });
}

export function useInventoryValuation(establishmentId: UUID) {
  const { session } = useSessionContext();
  return useQuery<InventoryValuation>({
    queryKey: [...queryKeys.inventory.dashboard(establishmentId), "valuation"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getValuation(establishmentId);
    },
    enabled: !!session && !!establishmentId,
  });
}

export function useItemsNeedingReorder(establishmentId: UUID) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockItem>>({
    queryKey: [...queryKeys.inventory.dashboard(establishmentId), "reorder"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItemsNeedingReorder({ establishment_id: establishmentId });
    },
    enabled: !!session && !!establishmentId,
  });
}
