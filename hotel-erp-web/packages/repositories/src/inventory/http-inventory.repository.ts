/**
 * HTTP implementation of `InventoryRepository`.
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
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { InventoryRepository } from "./inventory.repository";

export class HttpInventoryRepository implements InventoryRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findItem(id: UUID): Promise<StockItem | null> {
    try {
      const res = await this.client.inventory.getItem(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listItems(): Promise<Paginated<StockItem>> {
    const result = await this.client.inventory.listItems();
    return {
      items: (result.data ?? []) as StockItem[],
      nextCursor: null,
    };
  }

  async *watchItems(): AsyncIterable<StockItem[]> {
    throw new Error(
      "HttpInventoryRepository.watchItems is not supported — use PowerSyncInventoryRepository",
    );
  }

  async listWarehouses(): Promise<Paginated<StockWarehouse>> {
    const result = await this.client.inventory.listWarehouses();
    return {
      items: (result.data ?? []) as StockWarehouse[],
      nextCursor: null,
    };
  }

  async listMovements(itemId: UUID): Promise<Paginated<StockMovement>> {
    // The Inventory API client doesn't expose listMovements(itemId) — the
    // PowerSync layer reads from the local cache. In back-office mode
    // this is a no-op placeholder (callers should use the inventory hooks
    // directly when they need movements).
    void itemId;
    return { items: [], nextCursor: null };
  }

  async recordMovement(input: RecordStockMovementInput): Promise<StockMovement> {
    const res = await this.client.inventory.recordMovement(input);
    return res.data;
  }

  async findTransfer(id: UUID): Promise<StockTransfer | null> {
    try {
      const res = await this.client.inventory.getTransfer(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listTransfers(query?: Query<StockTransfer>): Promise<Paginated<StockTransfer>> {
    const f = query?.filter as Partial<StockTransfer> | undefined;
    const establishmentId = (f?.establishment_id ?? "") as UUID;
    const result = await this.client.inventory.listTransfers(establishmentId);
    return {
      items: (result.data ?? []) as StockTransfer[],
      nextCursor: null,
    };
  }

  async *watchTransfers(): AsyncIterable<StockTransfer[]> {
    throw new Error(
      "HttpInventoryRepository.watchTransfers is not supported — use PowerSyncInventoryRepository",
    );
  }

  async findCount(id: UUID): Promise<InventoryCount | null> {
    try {
      const res = await this.client.inventory.getInventoryCount(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listCounts(query?: Query<InventoryCount>): Promise<Paginated<InventoryCount>> {
    const f = query?.filter as Partial<InventoryCount> | undefined;
    const establishmentId = (f?.establishment_id ?? "") as UUID;
    const result = await this.client.inventory.listInventoryCounts(establishmentId);
    return {
      items: (result.data ?? []) as InventoryCount[],
      nextCursor: null,
    };
  }

  async *watchCounts(): AsyncIterable<InventoryCount[]> {
    throw new Error(
      "HttpInventoryRepository.watchCounts is not supported — use PowerSyncInventoryRepository",
    );
  }
}