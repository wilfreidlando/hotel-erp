/**
 * Inventory (Module 34) repository contract.
 *
 * Critical for offline-first because the warehouse / store / kitchen
 * terminals work with intermittent connectivity (WiFi drops, basement
 * cold rooms, …). The PowerSync implementation is the primary path.
 */
import type {
  InventoryCount,
  RecordStockMovementInput,
  StockItem,
  StockMovement,
  StockTransfer,
  StockWarehouse,
  UUID,
} from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface InventoryRepository {
  // ---- Items -------------------------------------------------------------
  findItem(id: UUID): Promise<StockItem | null>;
  listItems(query?: Query<StockItem>): Promise<Paginated<StockItem>>;
  watchItems(query?: Query<StockItem>): AsyncIterable<StockItem[]>;

  // ---- Warehouses --------------------------------------------------------
  listWarehouses(query?: Query<StockWarehouse>): Promise<Paginated<StockWarehouse>>;

  // ---- Movements --------------------------------------------------------
  listMovements(itemId: UUID): Promise<Paginated<StockMovement>>;
  recordMovement(input: RecordStockMovementInput): Promise<StockMovement>;

  // ---- Transfers ---------------------------------------------------------
  findTransfer(id: UUID): Promise<StockTransfer | null>;
  listTransfers(
    query?: Query<StockTransfer>,
  ): Promise<Paginated<StockTransfer>>;
  watchTransfers(
    query?: Query<StockTransfer>,
  ): AsyncIterable<StockTransfer[]>;

  // ---- Inventory counts --------------------------------------------------
  findCount(id: UUID): Promise<InventoryCount | null>;
  listCounts(
    query?: Query<InventoryCount>,
  ): Promise<Paginated<InventoryCount>>;
  watchCounts(
    query?: Query<InventoryCount>,
  ): AsyncIterable<InventoryCount[]>;
}