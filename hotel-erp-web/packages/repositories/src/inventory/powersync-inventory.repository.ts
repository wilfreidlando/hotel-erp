/**
 * PowerSync (offline-first) implementation of `InventoryRepository`.
 *
 * Chantier 5, Lot 6 (D-065, M34-É3) — `recordMovement` écrit
 * désormais réellement en local puis met en file (`pending_mutations`),
 * vers `establishment/inventory/movements`, l'endpoint en ligne déjà
 * correctement préfixé (contrairement à Maintenance/Caisse, aucun
 * correctif de route n'était nécessaire ici). Les autres verbes
 * (transferts, validation d'inventaire) restent en ligne uniquement,
 * comme le pose la fiche M34 §Comportement hors-ligne — pas une
 * régression, une frontière déjà posée.
 *
 * `findCount`/`listCounts`/`watchCounts` ciblaient `inventory_counts`,
 * une table qui n'a jamais existé côté serveur (la vraie table est
 * `stock_inventory_counts`) — corrigé au passage.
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

interface PowerSyncInventoryRepositoryOptions {
  terminalId?: string;
}

export class PowerSyncInventoryRepository implements InventoryRepository {
  private readonly terminalId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncInventoryRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
  }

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
    const idempotencyKey = input.stock_operation_id ?? mintIdempotencyKey();
    const movementId = input.id ?? mintIdempotencyKey();
    const now = new Date().toISOString();
    const quantity = Number(input.quantity);
    const unitCost = Number(input.unit_cost ?? "0");

    await this.db.execute("BEGIN", []);
    try {
      // Écriture locale optimiste du fait — le solde
      // (`stock_levels`) n'est PAS recalculé ici : M34-6 le réserve
      // au serveur, jamais à l'écriture locale. Une consultation
      // locale du solde reste donc potentiellement périmée jusqu'à
      // la remontée, conformément à la fiche M34 §Comportement hors-ligne.
      await this.db.execute(
        `INSERT INTO stock_movements
           (id, establishment_id, stock_item_id, warehouse_id, type,
            quantity, unit_cost, total_cost, source_type, source_id,
            reason, stock_operation_id, terminal_id, occurred_at,
            created_offline, lamport_seq)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)`,
        [
          movementId,
          input.establishment_id,
          input.stock_item_id,
          input.warehouse_id,
          input.type,
          quantity,
          unitCost,
          Math.round(quantity * unitCost * 100) / 100,
          input.source_type ?? null,
          input.source_id ?? null,
          input.reason ?? null,
          idempotencyKey,
          this.terminalId,
          now,
        ],
      );
      await this.db.execute(
        `INSERT INTO pending_mutations
           (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
        [
          mintIdempotencyKey(),
          input.establishment_id,
          this.terminalId,
          "/establishment/inventory/movements",
          "POST",
          JSON.stringify({
            ...input,
            id: movementId,
            stock_operation_id: idempotencyKey,
            terminal_id: this.terminalId,
            created_offline: true,
          }),
          idempotencyKey,
          now,
          0,
          "pending",
        ],
      );
      await this.db.execute("COMMIT", []);
    } catch (e) {
      await this.db.execute("ROLLBACK", []);
      throw e;
    }

    const row = await this.db.getOptional<StockMovement>(
      "SELECT * FROM stock_movements WHERE id = ?",
      [movementId],
    );
    return row!;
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
      "SELECT * FROM stock_inventory_counts WHERE id = ?",
      [id],
    );
    return row ?? null;
  }

  async listCounts(query?: Query<InventoryCount>): Promise<Paginated<InventoryCount>> {
    const f = query?.filter as Partial<InventoryCount> | undefined;
    let sql = "SELECT * FROM stock_inventory_counts ORDER BY started_at DESC LIMIT 100";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_inventory_counts WHERE establishment_id = ? ORDER BY started_at DESC LIMIT 100";
      params.push(f.establishment_id);
    }
    const rows = await this.db.getAll<InventoryCount>(sql, params);
    return { items: rows, nextCursor: null };
  }

  async *watchCounts(query?: Query<InventoryCount>): AsyncIterable<InventoryCount[]> {
    const f = query?.filter as Partial<InventoryCount> | undefined;
    let sql = "SELECT * FROM stock_inventory_counts ORDER BY started_at DESC";
    const params: unknown[] = [];
    if (f?.establishment_id) {
      sql = "SELECT * FROM stock_inventory_counts WHERE establishment_id = ? ORDER BY started_at DESC";
      params.push(f.establishment_id);
    }
    for await (const rows of this.db.watch(sql, params)) {
      yield rows as unknown as InventoryCount[];
    }
  }
}
