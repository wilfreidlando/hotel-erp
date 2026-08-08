/**
 * PowerSync (offline-first) implementation of `InventoryRepository`.
 *
 * The PowerSync table `stock_items` mirrors the server, with offline
 * writes queued for sync. The PowerSync backend applies LWW via the
 * per-establishment Lamport clock and re-validates stock balances on
 * replay (negative quantities are rejected).
 */
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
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
import type { InventoryRepository } from "./inventory.repository";

interface StockItemRow extends StockItem {
  created_offline: number;
  terminal_id: string | null;
  lamport_seq: number;
  synced_at: string | null;
}

export class PowerSyncInventoryRepository implements InventoryRepository {
  constructor(private readonly db: AbstractPowerSyncDatabase) {}

  async findItem(id: UUID): Promise<StockItem | null> {
    const row = await this.db.getOptional<StockItemRow>(
      "SELECT * FROM stock_items WHERE id = ?",
      [id],
    );
    return (row as unknown as StockItem | null) ?? null;
  }

  async listItems(query?: Query<StockItem>): Promise<Paginated<StockItem>> {
    const f = query?.filter as Partial<StockItem> | undefined;
    let sql = "SELECT * FROM stock_items ORDER BY name ASC LIMIT 200";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_items WHERE establishment_id = ? ORDER BY name ASC LIMIT 200";
      params.push(f.establishment_id);
    }
    const rows = await this.db.getAll<StockItemRow>(sql, params);
    return {
      items: rows as unknown as StockItem[],
      nextCursor: null,
    };
  }

  async *watchItems(query?: Query<StockItem>): AsyncIterable<StockItem[]> {
    const f = query?.filter as Partial<StockItem> | undefined;
    let sql = "SELECT * FROM stock_items ORDER BY name ASC";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_items WHERE establishment_id = ? ORDER BY name ASC";
      params.push(f.establishment_id);
    }
    for await (const rows of this.db.watch(sql, params)) {
      yield (rows as unknown as StockItemRow[]) as unknown as StockItem[];
    }
  }

  async listWarehouses(query?: Query<StockWarehouse>): Promise<Paginated<StockWarehouse>> {
    const f = query?.filter as Partial<StockWarehouse> | undefined;
    let sql = "SELECT * FROM stock_warehouses ORDER BY name ASC LIMIT 200";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_warehouses WHERE establishment_id = ? ORDER BY name ASC LIMIT 200";
      params.push(f.establishment_id);
    }
    const rows = await this.db.getAll<StockWarehouse>(sql, params);
    return { items: rows, nextCursor: null };
  }

  async listMovements(itemId: UUID): Promise<Paginated<StockMovement>> {
    const rows = await this.db.getAll<StockMovement>(
      "SELECT * FROM stock_movements WHERE stock_item_id = ? ORDER BY occurred_at DESC LIMIT 200",
      [itemId],
    );
    return { items: rows, nextCursor: null };
  }

  async recordMovement(input: RecordStockMovementInput): Promise<StockMovement> {
    const id = mintIdempotencyKey();
    const now = new Date().toISOString();
    await this.db.execute(
      "INSERT INTO stock_movements (id, stock_item_id, warehouse_id, movement_type, quantity, unit_cost, occurred_at, reason, recorded_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
      [
        id,
        input.stock_item_id,
        input.warehouse_id ?? null,
        input.type,
        String(input.quantity),
        input.unit_cost ?? null,
        now,
        input.reason ?? null,
        null,
      ],
    );
    const row = await this.db.get(
      "SELECT * FROM stock_movements WHERE id = ?",
      [id],
    );
    return row as unknown as StockMovement;
  }

  async findTransfer(id: UUID): Promise<StockTransfer | null> {
    const row = await this.db.getOptional<StockTransfer>(
      "SELECT * FROM stock_transfers WHERE id = ?",
      [id],
    );
    return row ?? null;
  }

  async listTransfers(query?: Query<StockTransfer>): Promise<Paginated<StockTransfer>> {
    const f = query?.filter as Partial<StockTransfer> | undefined;
    let sql = "SELECT * FROM stock_transfers ORDER BY requested_at DESC LIMIT 100";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_transfers WHERE establishment_id = ? ORDER BY requested_at DESC LIMIT 100";
      params.push(f.establishment_id);
    }
    const rows = await this.db.getAll<StockTransfer>(sql, params);
    return { items: rows, nextCursor: null };
  }

  async *watchTransfers(query?: Query<StockTransfer>): AsyncIterable<StockTransfer[]> {
    const f = query?.filter as Partial<StockTransfer> | undefined;
    let sql = "SELECT * FROM stock_transfers ORDER BY requested_at DESC";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_transfers WHERE establishment_id = ? ORDER BY requested_at DESC";
      params.push(f.establishment_id);
    }
    for await (const rows of this.db.watch(sql, params)) {
      yield rows as unknown as StockTransfer[];
    }
  }

  async findCount(id: UUID): Promise<InventoryCount | null> {
    const row = await this.db.getOptional<InventoryCount>(
      "SELECT * FROM inventory_counts WHERE id = ?",
      [id],
    );
    return row ?? null;
  }

  async listCounts(query?: Query<InventoryCount>): Promise<Paginated<InventoryCount>> {
    const f = query?.filter as Partial<InventoryCount> | undefined;
    let sql = "SELECT * FROM inventory_counts ORDER BY started_at DESC LIMIT 100";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM inventory_counts WHERE establishment_id = ? ORDER BY started_at DESC LIMIT 100";
      params.push(f.establishment_id);
    }
    const rows = await this.db.getAll<InventoryCount>(sql, params);
    return { items: rows, nextCursor: null };
  }

  async *watchCounts(query?: Query<InventoryCount>): AsyncIterable<InventoryCount[]> {
    const f = query?.filter as Partial<InventoryCount> | undefined;
    let sql = "SELECT * FROM inventory_counts ORDER BY started_at DESC";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM inventory_counts WHERE establishment_id = ? ORDER BY started_at DESC";
      params.push(f.establishment_id);
    }
    for await (const rows of this.db.watch(sql, params)) {
      yield rows as unknown as InventoryCount[];
    }
  }
}