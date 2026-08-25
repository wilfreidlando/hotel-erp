/**
 * Module 34 — Inventory (Stocks) shared types.
 *
 * Multi-magasin strict avec ségrégation BAR ↔ KITCHEN (ADR-0027).
 * Endpoint shape mirrors `/api/v1/inventory/*`.
 */

import type { ISODateString, UUID } from "./common";

// ---- Warehouses --------------------------------------------------------

/**
 * Audit M34 Lot K — the legacy WarehouseKind dropped `HOUSEKEEPING` and
 * `ECONOMAT` from the front-end surface even though both exist on the
 * backend and are used by the decoupled listeners. They are restored.
 */
export type WarehouseKind =
  | "KITCHEN"
  | "BAR"
  | "PASTRY"
  | "ECONOMAT"
  | "TECHNIQUE"
  | "MINIBAR_STOCK"
  | "HOUSEKEEPING"
  | "OTHER";

export interface StockWarehouse {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  kind: WarehouseKind;
  address: string | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateStockWarehouseInput {
  establishment_id: UUID;
  code: string;
  name: string;
  kind: WarehouseKind;
  address?: string | null;
  is_active?: boolean;
}

// ---- Stock items -------------------------------------------------------

/**
 * Audit M34 Lot K — the canonical list as the backend Laravel enum
 * (`StockItemKind`). Earlier versions in the front-end surfaced
 * different values (`ALCOHOL`, `AMENITY`, `CLEANING`,
 * `MAINTENANCE`) that never existed server-side.
 */
export type StockItemKind =
  | "FOOD"
  | "BEVERAGE"
  | "CONSUMABLE"
  | "SPARE_PART"
  | "LINEN"
  | "OTHER";

export type Unit =
  | "KG"
  | "G"
  | "L"
  | "CL"
  | "UNIT"
  | "BOTTLE"
  | "CASE"
  | "HOUR"
  | "OTHER";

export type ValuationMethod = "AVG_COST" | "FIFO" | "LIFO" | "STANDARD";

export interface StockItem {
  id: UUID;
  establishment_id: UUID;
  sku: string;
  name: string;
  description: string | null;
  kind: StockItemKind;
  unit: Unit;
  category_id: UUID | null;
  default_warehouse_id: UUID | null;
  default_supplier_id: UUID | null;
  tax_id: UUID | null;
  barcode: string | null;
  cost_price: string;
  sale_price: string | null;
  tax_rate: string;
  min_stock: string;
  max_stock: string | null;
  reorder_qty: string;
  valuation_method: ValuationMethod;
  is_perishable: boolean;
  default_expiry_date: string | null;
  track_lots: boolean;
  allergens: string[] | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateStockItemInput {
  establishment_id: UUID;
  sku: string;
  name: string;
  kind: StockItemKind;
  unit?: Unit;
  description?: string | null;
  category_id?: UUID | null;
  default_warehouse_id?: UUID | null;
  default_supplier_id?: UUID | null;
  tax_id?: UUID | null;
  barcode?: string | null;
  cost_price?: string;
  sale_price?: string | null;
  tax_rate?: string;
  min_stock?: string;
  max_stock?: string | null;
  reorder_qty?: string;
  valuation_method?: ValuationMethod;
  is_perishable?: boolean;
  default_expiry_date?: string | null;
  track_lots?: boolean;
  allergens?: string[] | null;
  is_active?: boolean;
}

// ---- Stock levels ------------------------------------------------------

export interface StockLevel {
  id: UUID;
  establishment_id: UUID;
  stock_item_id: UUID;
  warehouse_id: UUID;
  quantity_on_hand: string;
  quantity_reserved: string;
  quantity_available: string;
  average_cost: string;
  last_movement_at: ISODateString | null;
  last_counted_at: ISODateString | null;
}

// ---- Stock movements ---------------------------------------------------

export type StockMovementType =
  | "PURCHASE_RECEIPT"
  | "SALE_CONSUMPTION"
  | "MINIBAR_CONSUMPTION"
  | "MAINTENANCE_CONSUMPTION"
  | "ROOM_SERVICE_CONSUMPTION"
  | "TRANSFER_OUT"
  | "TRANSFER_IN"
  | "INVENTORY_ADJUSTMENT"
  | "WASTAGE"
  | "RETURN_TO_SUPPLIER"
  | "OPENING_BALANCE";

export interface StockMovement {
  id: UUID;
  establishment_id: UUID;
  stock_item_id: UUID;
  warehouse_id: UUID;
  type: StockMovementType;
  /** Signed (positive = IN, negative = OUT). */
  quantity: string;
  unit_cost: string;
  total_cost: string;
  source_type: string | null;
  source_id: UUID | null;
  reason: string | null;
  /** Idempotency key. */
  stock_operation_id: UUID;
  actor_user_id: UUID | null;
  terminal_id: UUID | null;
  occurred_at: ISODateString;
  created_offline: boolean;
  lamport_seq: number;
  synced_at: ISODateString | null;
  created_at: ISODateString;
}

export interface RecordStockMovementInput {
  establishment_id: UUID;
  stock_item_id: UUID;
  warehouse_id: UUID;
  type: StockMovementType;
  quantity: string;
  unit_cost?: string;
  source_type?: string | null;
  source_id?: UUID | null;
  reason?: string | null;
  /** Idempotency key. Re-submitting the same key returns the existing movement. */
  stock_operation_id?: UUID;
  lot_reference?: string | null;
  expiry_date?: string | null;
  /**
   * Id généré côté client (UUIDv7) pour un mouvement enregistré
   * hors-ligne — sert seulement à l'affichage local immédiat ;
   * `stock_operation_id` reste la clé de dédoublonnage (chantier 5,
   * Lot 6, ADR-0050 §2.7).
   */
  id?: UUID;
}

// ---- Transfers ---------------------------------------------------------

export type StockTransferStatus = "DRAFT" | "IN_TRANSIT" | "COMPLETED" | "CANCELLED";

export interface StockTransfer {
  id: UUID;
  establishment_id: UUID;
  reference: string;
  status: StockTransferStatus;
  source_warehouse_id: UUID;
  target_warehouse_id: UUID;
  requested_by: UUID | null;
  requested_at: ISODateString;
  completed_by: UUID | null;
  completed_at: ISODateString | null;
  reason: string | null;
  lines: Array<{
    id: UUID;
    stock_item_id: UUID;
    quantity: string;
    unit_cost: string;
    lot_reference: string | null;
  }>;
}

export interface CreateStockTransferInput {
  establishment_id: UUID;
  source_warehouse_id: UUID;
  target_warehouse_id: UUID;
  reason?: string | null;
  lines: Array<{
    stock_item_id: UUID;
    quantity: string;
    unit_cost?: string;
    lot_reference?: string | null;
  }>;
}

// ---- Inventory counts --------------------------------------------------

export type InventoryCountStatus =
  | "DRAFT"
  | "IN_PROGRESS"
  | "AWAITING_VALIDATION"
  | "VALIDATED"
  | "CANCELLED";

export interface InventoryCount {
  id: UUID;
  establishment_id: UUID;
  warehouse_id: UUID;
  reference: string;
  status: InventoryCountStatus;
  started_by: UUID | null;
  started_at: ISODateString;
  validated_by: UUID | null;
  validated_at: ISODateString | null;
  cancelled_by: UUID | null;
  cancelled_at: ISODateString | null;
  total_variance_cost: string;
  notes: string | null;
  /** Lot C — pre-counted items in the warehouse, used to pre-fill the counting grid. */
  lines_count?: number;
  lines: Array<{
    id: UUID;
    stock_item_id: UUID;
    theoretical_qty: string;
    counted_qty: string;
    variance_qty: string;
    unit_cost: string;
    variance_cost: string;
    justification: string | null;
    lot_reference: string | null;
  }>;
}

export interface ExpectedInventoryItem {
  stock_item_id: UUID;
  sku: string;
  name: string;
  /** Wire format — the SQL layer returns the raw `units` string. */
  unit: string;
  /** Wire format — the SQL layer returns the raw `kind` enum value. */
  kind: string;
  theoretical_qty: string;
}

export interface StockItemCategory {
  id: UUID;
  establishment_id: UUID;
  parent_id: UUID | null;
  code: string;
  name: string;
  kind: StockItemKind;
  items_count?: number;
}

export interface CreateStockItemCategoryInput {
  establishment_id: UUID;
  code: string;
  name: string;
  kind: StockItemKind;
  parent_id?: UUID | null;
}

export interface CreateInventoryCountInput {
  establishment_id: UUID;
  warehouse_id: UUID;
  notes?: string | null;
}

export interface SaveInventoryCountLinesInput {
  lines: Array<{
    stock_item_id: UUID;
    counted_qty: string;
    justification?: string | null;
    lot_reference?: string | null;
  }>;
}

// ---- Dashboard / valuation --------------------------------------------

export interface InventoryValuation {
  establishment_id: UUID;
  total_quantity: string;
  total_value: string;
  by_kind: Record<string, string>;
}

export interface InventoryDashboard {
  valuation: InventoryValuation;
  low_stock_count: number;
  out_of_stock_count: number;
  pending_inventory_counts: number;
  /** Lot F — counters surfaced for the manager dashboard. */
  active_warehouses_count?: number;
  movements_today_count?: number;
  /** M34.4 — péremption et rappels. */
  expiry?: ExpiryStats;
}

export interface ExpiryStats {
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
}

// ---- List query args ---------------------------------------------------

export interface ListStockItemsArgs {
  establishment_id?: UUID;
  kind?: StockItemKind;
  warehouse_id?: UUID;
  low_stock?: boolean;
  search?: string;
  is_active?: boolean;
  is_perishable?: boolean;
  track_lots?: boolean;
  page?: number;
  per_page?: number;
}

export interface ListStockWarehousesArgs {
  establishment_id?: UUID;
  kind?: WarehouseKind;
  active_only?: boolean;
  page?: number;
  per_page?: number;
}

export interface ListStockMovementsArgs {
  establishment_id?: UUID;
  stock_item_id?: UUID;
  warehouse_id?: UUID;
  type?: StockMovementType | StockMovementType[];
  source_type?: string;
  direction?: "in" | "out";
  date_from?: string;
  date_to?: string;
  search?: string;
  page?: number;
  per_page?: number;
}