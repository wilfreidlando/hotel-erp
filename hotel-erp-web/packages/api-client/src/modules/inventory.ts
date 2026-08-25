/**
 * Module 34 — Inventory (Stocks) client.
 *
 * Multi-magasin strict avec ségrégation BAR ↔ KITCHEN (ADR-0027).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateGoodsReceiptInput,
  CreateInventoryCountInput,
  CreatePurchaseOrderInput,
  CreatePurchaseRequestInput,
  CreateStockItemInput,
  CreateStockTransferInput,
  CreateStockWarehouseInput,
  CreateSupplierInput,
  CreateSupplierInvoiceInput,
  InventoryCount,
  InventoryDashboard,
  InventoryValuation,
  ListGoodsReceiptsArgs,
  ListPurchaseOrdersArgs,
  ListPurchaseRequestsArgs,
  ListStockItemsArgs,
  ListStockMovementsArgs,
  ListStockWarehousesArgs,
  ListSuppliersArgs,
  ListSupplierInvoicesArgs,
  PaginatedResult,
  PurchaseOrder,
  PurchaseRequest,
  RecordStockMovementInput,
  SaveInventoryCountLinesInput,
  StockItem,
  StockItemKind,
  StockLevel,
  StockMovement,
  StockTransfer,
  StockWarehouse,
  Supplier,
  SupplierInvoice,
  SupplierInvoiceStatus,
  StockItemCategory,
  CreateStockItemCategoryInput,
  WarehouseKind,
  UUID,
} from "@hotel-erp/domain-types";

export class InventoryClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Warehouses --------------------------------------------------------

  public async listWarehouses(args?: ListStockWarehousesArgs): Promise<PaginatedResult<StockWarehouse>> {
    return this.http.fetchJson<PaginatedResult<StockWarehouse>>(
      "/establishment/inventory/warehouses",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async createWarehouse(input: CreateStockWarehouseInput): Promise<ApiResponse<StockWarehouse>> {
    return this.http.fetchJson<ApiResponse<StockWarehouse>>("/establishment/inventory/warehouses", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async getWarehouse(id: UUID): Promise<ApiResponse<StockWarehouse>> {
    return this.http.fetchJson<ApiResponse<StockWarehouse>>(`/establishment/inventory/warehouses/${id}`);
  }

  public async updateWarehouse(id: UUID, input: Partial<CreateStockWarehouseInput>): Promise<ApiResponse<StockWarehouse>> {
    return this.http.fetchJson<ApiResponse<StockWarehouse>>(`/establishment/inventory/warehouses/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async deleteWarehouse(id: UUID): Promise<ApiResponse<{ deleted: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ deleted: boolean }>>(`/establishment/inventory/warehouses/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Items -------------------------------------------------------------

  public async listItems(args?: ListStockItemsArgs): Promise<PaginatedResult<StockItem>> {
    return this.http.fetchJson<PaginatedResult<StockItem>>(
      "/establishment/inventory/items",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getItem(id: UUID): Promise<ApiResponse<StockItem>> {
    return this.http.fetchJson<ApiResponse<StockItem>>(`/establishment/inventory/items/${id}`);
  }

  public async createItem(input: CreateStockItemInput): Promise<ApiResponse<StockItem>> {
    return this.http.fetchJson<ApiResponse<StockItem>>("/establishment/inventory/items", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updateItem(id: UUID, input: Partial<CreateStockItemInput>): Promise<ApiResponse<StockItem>> {
    return this.http.fetchJson<ApiResponse<StockItem>>(`/establishment/inventory/items/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async archiveItem(id: UUID): Promise<ApiResponse<StockItem>> {
    return this.http.fetchJson<ApiResponse<StockItem>>(`/establishment/inventory/items/${id}/archive`, {
      method: "POST",
    });
  }

  public async restoreItem(id: UUID): Promise<ApiResponse<StockItem>> {
    return this.http.fetchJson<ApiResponse<StockItem>>(`/establishment/inventory/items/${id}/restore`, {
      method: "POST",
    });
  }

  public async deleteItem(id: UUID): Promise<ApiResponse<{ deleted: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ deleted: boolean }>>(`/establishment/inventory/items/${id}`, {
      method: "DELETE",
    });
  }

  public async getItemLevels(id: UUID): Promise<PaginatedResult<StockLevel>> {
    return this.http.fetchJson<PaginatedResult<StockLevel>>(`/establishment/inventory/items/${id}/levels`);
  }

  public async getItemMovements(id: UUID, args?: ListStockMovementsArgs): Promise<PaginatedResult<StockMovement>> {
    return this.http.fetchJson<PaginatedResult<StockMovement>>(
      `/establishment/inventory/items/${id}/movements`,
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getItemLots(id: UUID): Promise<{ data: Array<{ lot_reference: string; quantity: string; expiry_date: string | null }> }> {
    return this.http.fetchJson<{ data: Array<{ lot_reference: string; quantity: string; expiry_date: string | null }> }>(
      `/establishment/inventory/items/${id}/lots`,
    );
  }

  public async listItemsNeedingReorder(args: { establishment_id: UUID }): Promise<PaginatedResult<StockItem>> {
    return this.http.fetchJson<PaginatedResult<StockItem>>(
      "/establishment/inventory/items-needing-reorder",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  // ---- Movements ---------------------------------------------------------

  public async listMovements(args: ListStockMovementsArgs): Promise<PaginatedResult<StockMovement>> {
    return this.http.fetchJson<PaginatedResult<StockMovement>>(
      "/establishment/inventory/movements",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async recordMovement(input: RecordStockMovementInput): Promise<ApiResponse<StockMovement>> {
    return this.http.fetchJson<ApiResponse<StockMovement>>("/establishment/inventory/movements", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Transfers ---------------------------------------------------------

  public async listTransfers(establishmentId: UUID, args?: { status?: string }): Promise<PaginatedResult<StockTransfer>> {
    return this.http.fetchJson<PaginatedResult<StockTransfer>>(
      "/establishment/inventory/transfers",
      {},
      { params: { establishment_id: establishmentId, ...(args ?? {}) } },
    );
  }

  public async createTransfer(input: CreateStockTransferInput): Promise<ApiResponse<StockTransfer>> {
    return this.http.fetchJson<ApiResponse<StockTransfer>>("/establishment/inventory/transfers", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async getTransfer(id: UUID): Promise<ApiResponse<StockTransfer>> {
    return this.http.fetchJson<ApiResponse<StockTransfer>>(`/establishment/inventory/transfers/${id}`);
  }

  public async cancelTransfer(id: UUID): Promise<ApiResponse<StockTransfer>> {
    return this.http.fetchJson<ApiResponse<StockTransfer>>(`/establishment/inventory/transfers/${id}/cancel`, {
      method: "POST",
    });
  }

  // ---- Inventory counts --------------------------------------------------

  public async listInventoryCounts(
    establishmentId: UUID,
    args?: { warehouse_id?: UUID; status?: string },
  ): Promise<PaginatedResult<InventoryCount>> {
    return this.http.fetchJson<PaginatedResult<InventoryCount>>(
      "/establishment/inventory/inventory-counts",
      {},
      { params: { establishment_id: establishmentId, ...(args ?? {}) } },
    );
  }

  public async createInventoryCount(input: CreateInventoryCountInput): Promise<ApiResponse<InventoryCount>> {
    return this.http.fetchJson<ApiResponse<InventoryCount>>("/establishment/inventory/inventory-counts", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async getInventoryCount(id: UUID): Promise<ApiResponse<InventoryCount>> {
    return this.http.fetchJson<ApiResponse<InventoryCount>>(`/establishment/inventory/inventory-counts/${id}`);
  }

public async getExpectedItems(id: UUID): Promise<ApiResponse<Array<{
    stock_item_id: UUID;
    sku: string;
    name: string;
    unit: string;
    kind: string;
    theoretical_qty: string;
  }>>> {
    return this.http.fetchJson<ApiResponse<Array<{
      stock_item_id: UUID;
      sku: string;
      name: string;
      unit: string;
      kind: string;
      theoretical_qty: string;
    }>>>(
      `/establishment/inventory/inventory-counts/${id}/expected-items`,
    );
  }

  public async saveInventoryCountLines(
    id: UUID,
    input: SaveInventoryCountLinesInput,
  ): Promise<ApiResponse<InventoryCount>> {
    return this.http.fetchJson<ApiResponse<InventoryCount>>(`/establishment/inventory/inventory-counts/${id}/lines`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async validateInventoryCount(id: UUID): Promise<ApiResponse<InventoryCount>> {
    return this.http.fetchJson<ApiResponse<InventoryCount>>(`/establishment/inventory/inventory-counts/${id}/validate`, {
      method: "POST",
    });
  }

  public async cancelInventoryCount(id: UUID): Promise<ApiResponse<InventoryCount>> {
    return this.http.fetchJson<ApiResponse<InventoryCount>>(`/establishment/inventory/inventory-counts/${id}/cancel`, {
      method: "POST",
    });
  }

  // ---- Dashboard ---------------------------------------------------------

  public async getValuation(establishmentId: UUID): Promise<InventoryValuation> {
    return this.http.fetchJson<InventoryValuation>(
      "/establishment/inventory/valuation",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }

  public async getDashboard(establishmentId: UUID): Promise<InventoryDashboard> {
    return this.http.fetchJson<InventoryDashboard>(
      "/establishment/inventory/dashboard",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }

  public async getExpiryStats(establishmentId: UUID): Promise<ApiResponse<{
    count_per_lot: number;
    count_expiring_7d: number;
    count_expiring_30d: number;
    count_expired: number;
    value_expired: number;
    lots: Array<{
      stock_item_id: UUID;
      sku: string;
      name: string;
      warehouse_id: UUID;
      lot_reference: string;
      expiry_date: string;
      quantity_on_hand: string;
      days_remaining: number;
    }>;
  }>> {
    return this.http.fetchJson<ApiResponse<{
      count_per_lot: number;
      count_expiring_7d: number;
      count_expiring_30d: number;
      count_expired: number;
      value_expired: number;
      lots: Array<{
        stock_item_id: UUID;
        sku: string;
        name: string;
        warehouse_id: UUID;
        lot_reference: string;
        expiry_date: string;
        quantity_on_hand: string;
        days_remaining: number;
      }>;
    }>>(`/establishment/inventory/expiry-stats`, {}, {
      params: { establishment_id: establishmentId },
    });
  }

  // ---- Categories (Lot H) -------------------------------------------

  public async listCategories(establishmentId: UUID): Promise<{ data: StockItemCategory[] }> {
    return this.http.fetchJson<{ data: StockItemCategory[] }>(
      "/establishment/inventory/categories",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }

  public async createCategory(input: CreateStockItemCategoryInput): Promise<ApiResponse<StockItemCategory>> {
    return this.http.fetchJson<ApiResponse<StockItemCategory>>(
      "/establishment/inventory/categories",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateCategory(id: UUID, patch: Partial<{ name: string; parent_id: UUID | null }>): Promise<ApiResponse<StockItemCategory>> {
    return this.http.fetchJson<ApiResponse<StockItemCategory>>(
      `/establishment/inventory/categories/${id}`,
      { method: "PATCH", body: JSON.stringify(patch) },
    );
  }

  public async deleteCategory(id: UUID): Promise<ApiResponse<{ deleted: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ deleted: boolean }>>(
      `/establishment/inventory/categories/${id}`,
      { method: "DELETE" },
    );
  }
}

// Re-exported for ergonomic imports — single barrel endpoint.
export type {
  InventoryCount,
  InventoryDashboard,
  InventoryValuation,
  StockItem,
  StockItemCategory,
  StockItemKind,
  StockLevel,
  StockMovement,
  StockTransfer,
  StockWarehouse,
  WarehouseKind,
};