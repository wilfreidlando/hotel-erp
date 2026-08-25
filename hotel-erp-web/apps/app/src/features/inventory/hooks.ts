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
  CreateStockItemCategoryInput,
  CreateStockItemInput,
  CreateStockTransferInput,
  CreateStockWarehouseInput,
  ExpectedInventoryItem,
  ExpiryStats,
  InventoryCount,
  InventoryDashboard,
  InventoryValuation,
  ListStockItemsArgs,
  ListStockMovementsArgs,
  ListStockWarehousesArgs,
  PaginatedResult,
  RecordStockMovementInput,
  SaveInventoryCountLinesInput,
  StockItem,
  StockItemCategory,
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
    staleTime: 30_000,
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

export function useDeleteStockWarehouse() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<{ deleted: boolean }, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.inventory.deleteWarehouse(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.inventory.warehouses() });
      toast.success("Entrepôt supprimé.");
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
    // Lot E — include the search term in the queryKey so React Query
    // re-fetches when the operator types.
    queryKey: ["stock-items", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listItems(args);
    },
    enabled: !!session,
    staleTime: 10_000,
  });
}

export function useStockItem(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<StockItem>({
    queryKey: ["stock-item", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.inventory.getItem(id);
      return res.data;
    },
    enabled: !!session && !!id,
    staleTime: 10_000,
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

export function useStockWarehouse(id: UUID) {
    const { session } = useSessionContext();
    return useQuery<StockWarehouse>({
        queryKey: ["stock-warehouse", id],
        queryFn: async () => {
            const client = createApiClient({ session });
            const res = await client.inventory.getWarehouse(id);
            return res.data;
        },
        enabled: !!session && !!id,
        staleTime: 30_000,
    });
}

/**
 * Lot C — list all the items that have a non-zero level in the given
 * warehouse. Filters the items list by `warehouse_id` (the backend
 * filter returns every item that has at least one level in this
 * warehouse, active or not).
 */
export function useWarehouseStock(warehouseId: UUID, args?: { search?: string; kind?: StockItem["kind"] }) {
    const { session } = useSessionContext();
    const establishmentId = session?.establishmentId ?? "";
    return useQuery<PaginatedResult<StockItem>>({
        queryKey: ["warehouse-stock", warehouseId, args ?? {}, establishmentId],
        queryFn: async () => {
            const client = createApiClient({ session });
            return client.inventory.listItems({
                establishment_id: establishmentId,
                warehouse_id: warehouseId,
                search: args?.search,
                kind: args?.kind,
                per_page: 200,
            });
        },
        enabled: !!session && !!establishmentId && !!warehouseId,
        staleTime: 10_000,
    });
}

export function useStockItemMovements(id: UUID, args?: ListStockMovementsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockMovement>>({
    queryKey: ["stock-item-movements", id, args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getItemMovements(id, args);
    },
    enabled: !!session && !!id,
  });
}

export interface StockItemLot {
  lot_reference: string;
  quantity: string;
  expiry_date: string | null;
}

export function useStockItemLots(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<{ data: StockItemLot[] }>({
    queryKey: ["stock-item-lots", id],
    queryFn: async () => {
      if (!session) return { data: [] };
      const client = createApiClient({ session });
      return client.inventory.getItemLots(id);
    },
    enabled: !!session && !!id,
    staleTime: 10_000,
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
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
      qc.invalidateQueries({ queryKey: ["stock-item", data.id] });
      toast.success(`Article ${data.name} ajouté au catalogue.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateStockItem(id: UUID) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockItem, ApiError, Partial<CreateStockItemInput>>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.inventory.updateItem(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: ["stock-item", id] });
      qc.invalidateQueries({ queryKey: ["stock-item", data.id] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      toast.success("Article mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useArchiveStockItem() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockItem, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.inventory.archiveItem(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
      toast.success("Article archivé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRestoreStockItem() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockItem, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.inventory.restoreItem(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
      toast.success("Article réactivé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Movements
// =====================================================================

export function useStockMovements(args: ListStockMovementsArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockMovement>>({
    queryKey: ["stock-movements", args],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listMovements(args);
    },
    enabled: !!session && !!args.establishment_id,
    staleTime: 10_000,
  });
}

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
      // Lot A — invalidate every inventory-related cache so the UI
      // reflects the new balance immediately.
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: ["stock-movements"] });
      qc.invalidateQueries({ queryKey: ["stock-item-movements"] });
      qc.invalidateQueries({ queryKey: ["stock-levels"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      qc.invalidateQueries({ queryKey: ["inventory", "movements"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.warehouses() });
      qc.invalidateQueries({ queryKey: ["inventory", "items-needing-reorder"] });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
      toast.success("Mouvement de stock enregistré.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Transfers
// =====================================================================

export function useStockTransfers(establishmentId: UUID, args?: { status?: string }) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<StockTransfer>>({
    queryKey: ["stock-transfers", establishmentId, args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listTransfers(establishmentId, args);
    },
    enabled: !!session && !!establishmentId,
  });
}

export function useStockTransfer(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<StockTransfer>({
    queryKey: ["stock-transfer", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.inventory.getTransfer(id);
      return res.data;
    },
    enabled: !!session && !!id,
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
      qc.invalidateQueries({ queryKey: ["stock-transfers"] });
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: ["stock-movements"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
      toast.success("Transfert effectué.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useCancelStockTransfer() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<StockTransfer, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.inventory.cancelTransfer(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["stock-transfers"] });
      toast.success("Transfert annulé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

// =====================================================================
// Inventory counts
// =====================================================================

export function useInventoryCounts(
  establishmentId: UUID,
  args?: { warehouse_id?: UUID; status?: string },
) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<InventoryCount>>({
    queryKey: ["inventory-counts", establishmentId, args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.listInventoryCounts(establishmentId, args);
    },
    enabled: !!session && !!establishmentId,
  });
}

export function useInventoryCount(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<InventoryCount>({
    queryKey: ["inventory-count", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.inventory.getInventoryCount(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useExpectedInventoryItems(id: UUID) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<ExpectedInventoryItem[]>>({
    queryKey: ["inventory-count-expected", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.inventory.getExpectedItems(id);
    },
    enabled: !!session && !!id,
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
      qc.invalidateQueries({ queryKey: ["inventory-counts"] });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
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
      qc.invalidateQueries({ queryKey: ["inventory-counts"] });
      qc.invalidateQueries({ queryKey: ["inventory-count", countId] });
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
      qc.invalidateQueries({ queryKey: ["inventory-counts"] });
      qc.invalidateQueries({ queryKey: ["stock-items"] });
      qc.invalidateQueries({ queryKey: ["stock-movements"] });
      qc.invalidateQueries({ queryKey: ["stock-levels"] });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.items() });
      qc.invalidateQueries({ queryKey: ["inventory", "dashboard"] });
      qc.invalidateQueries({ queryKey: ["inventory", "items-needing-reorder"] });
      toast.success("Inventaire validé. Stock recalé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useCancelInventoryCount() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<InventoryCount, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.inventory.cancelInventoryCount(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["inventory-counts"] });
      toast.success("Inventaire annulé.");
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

// =====================================================================
// Categories (Lot H)
// =====================================================================

export function useExpiryStats(establishmentId: UUID) {
    const { session } = useSessionContext();
    return useQuery<ExpiryStats>({
        queryKey: ["expiry-stats", establishmentId],
        queryFn: async () => {
            if (!session) {
                return {
                    count_per_lot: 0,
                    count_expiring_7d: 0,
                    count_expiring_30d: 0,
                    count_expired: 0,
                    value_expired: 0,
                    lots: [],
                };
            }
            const client = createApiClient({ session });
            const res = await client.inventory.getExpiryStats(establishmentId);
            return res.data as unknown as ExpiryStats;
        },
        enabled: !!session && !!establishmentId,
        staleTime: 60_000, // scan runs once a day — keep cached for 1min
    });
}

export function useStockItemCategories(establishmentId: UUID) {
    const { session } = useSessionContext();
    return useQuery<{ data: StockItemCategory[] }>({
        queryKey: ["stock-categories", establishmentId],
        queryFn: async () => {
            const client = createApiClient({ session });
            return client.inventory.listCategories(establishmentId);
        },
        enabled: !!session && !!establishmentId,
        staleTime: 30_000,
    });
}

export function useCreateStockItemCategory() {
    const { session } = useSessionContext();
    const qc = useQueryClient();
    const toast = useToast();
    return useMutation<StockItemCategory, ApiError, CreateStockItemCategoryInput>({
        mutationFn: async (input) => {
            const client = createApiClient({ session });
            const res = await client.inventory.createCategory(input);
            return res.data;
        },
        onSuccess: () => {
            qc.invalidateQueries({ queryKey: ["stock-categories"] });
            toast.success("Catégorie créée.");
        },
        onError: (err) => toast.error(friendlyApiMessage(err)),
    });
}

export function useUpdateStockItemCategory() {
    const { session } = useSessionContext();
    const qc = useQueryClient();
    const toast = useToast();
    return useMutation<StockItemCategory, ApiError, { id: UUID; patch: Partial<{ name: string; parent_id: UUID | null }> }>({
        mutationFn: async ({ id, patch }) => {
            const client = createApiClient({ session });
            const res = await client.inventory.updateCategory(id, patch);
            return res.data;
        },
        onSuccess: () => {
            qc.invalidateQueries({ queryKey: ["stock-categories"] });
            toast.success("Catégorie mise à jour.");
        },
        onError: (err) => toast.error(friendlyApiMessage(err)),
    });
}

export function useDeleteStockItemCategory() {
    const { session } = useSessionContext();
    const qc = useQueryClient();
    const toast = useToast();
    return useMutation<{ deleted: boolean }, ApiError, UUID>({
        mutationFn: async (id) => {
            const client = createApiClient({ session });
            const res = await client.inventory.deleteCategory(id);
            return res.data;
        },
        onSuccess: () => {
            qc.invalidateQueries({ queryKey: ["stock-categories"] });
            toast.success("Catégorie supprimée.");
        },
        onError: (err) => toast.error(friendlyApiMessage(err)),
    });
}

// Re-imports so consumers can grab `ApiResponse` from a single place.
import type { ApiResponse } from "@hotel-erp/api-client";