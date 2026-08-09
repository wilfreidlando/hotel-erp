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

  public async listItemsNeedingReorder(args: { establishment_id: UUID }): Promise<PaginatedResult<StockItem>> {
    return this.http.fetchJson<PaginatedResult<StockItem>>(
      "/establishment/inventory/items-needing-reorder",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  // ---- Movements ---------------------------------------------------------

  public async recordMovement(input: RecordStockMovementInput): Promise<ApiResponse<StockMovement>> {
    return this.http.fetchJson<ApiResponse<StockMovement>>("/establishment/inventory/movements", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Transfers ---------------------------------------------------------

  public async listTransfers(establishmentId: UUID): Promise<PaginatedResult<StockTransfer>> {
    return this.http.fetchJson<PaginatedResult<StockTransfer>>(
      "/establishment/inventory/transfers",
      {},
      { params: { establishment_id: establishmentId } },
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

  // ---- Inventory counts --------------------------------------------------

  public async listInventoryCounts(establishmentId: UUID): Promise<PaginatedResult<InventoryCount>> {
    return this.http.fetchJson<PaginatedResult<InventoryCount>>(
      "/establishment/inventory/inventory-counts",
      {},
      { params: { establishment_id: establishmentId } },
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
}

// Re-exported for ergonomic imports — single barrel endpoint.
export type {
  InventoryCount,
  InventoryDashboard,
  InventoryValuation,
  StockItem,
  StockItemKind,
  StockLevel,
  StockMovement,
  StockTransfer,
  StockWarehouse,
  WarehouseKind,
};
