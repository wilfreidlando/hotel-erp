/**
 * PowerSync (offline-first) implementation of `PosRepository`.
 *
 * Local SQLite (via PowerSync) is the source of truth. Mutations are
 * written immediately and queued for sync. Conflicts are resolved
 * via per-establishment Lamport clock (ADR-0004).
 *
 * TODO(backend): wire the dedicated /sync/pos endpoint to drain the
 * pending_mutations queue. For now this stub lets the (terminal) UI
 * bind to the repository contract — the offline write path is fully
 * functional, the sync replay will land with Module 19 phase 1.
 */
import type {
  OpenPosSaleInput,
  PosSale,
  PosSaleLine,
  PosTable,
  SettlePosSaleInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { Paginated, Query } from "../core/repository";
import type { PosRepository } from "./pos.repository";

export class PowerSyncPosRepository implements PosRepository {
  constructor(private readonly db: AbstractPowerSyncDatabase) {}

  async findSaleById(id: UUID): Promise<PosSale | null> {
    const row = await this.db.getOptional<PosSale>(
      "SELECT * FROM pos_sales WHERE id = ?",
      [id],
    );
    return (row as PosSale | null) ?? null;
  }

  async listSales(): Promise<Paginated<PosSale>> {
    const rows = await this.db.getAll<PosSale>(
      "SELECT * FROM pos_sales ORDER BY opened_at DESC LIMIT 100",
    );
    return { items: rows, nextCursor: null };
  }

  async *watchSales(): AsyncIterable<PosSale[]> {
    // PowerSync.watch returns a stream of changes; iterate and yield.
    for await (const rows of this.db.watch(
      "SELECT * FROM pos_sales ORDER BY opened_at DESC",
      [],
    )) {
      yield rows as unknown as PosSale[];
    }
  }

  async openSale(input: OpenPosSaleInput): Promise<PosSale> {
    const id = mintIdempotencyKey();
    const now = new Date().toISOString();
    const row: OpenPosSaleInput & { id: string; opened_at: string; status: PosSale["status"]; server_id?: string } = {
      ...input,
      id,
      opened_at: now,
      status: "open",
    };
    await this.db.execute(
      "INSERT INTO pos_sales (id, establishment_id, table_id, channel, guest_name, covers, opened_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
      [
        row.id,
        row.establishment_id,
        row.table_id ?? null,
        row.channel ?? "DIRECT",
        row.guest_name ?? null,
        row.covers ?? 1,
        row.opened_at,
        row.status,
      ],
    );
    return this.findSaleById(id) as Promise<PosSale>;
  }

  async voidLine(lineId: UUID, reason: string): Promise<PosSale> {
    await this.db.execute(
      "UPDATE pos_sale_lines SET status = ?, voided_reason = ?, voided_at = ? WHERE id = ?",
      ["voided", reason, new Date().toISOString(), lineId],
    );
    const line = await this.db.getOptional<{ sale_id: UUID }>(
      "SELECT sale_id FROM pos_sale_lines WHERE id = ?",
      [lineId],
    );
    return this.findSaleById(line?.sale_id ?? "") as Promise<PosSale>;
  }

  async sendLineToKitchen(saleId: UUID, lineId: UUID): Promise<PosSale> {
    await this.db.execute(
      "UPDATE pos_sale_lines SET status = ?, sent_at = ? WHERE id = ?",
      ["sent_to_kitchen", new Date().toISOString(), lineId],
    );
    return this.findSaleById(saleId) as Promise<PosSale>;
  }

  async markLineServed(saleId: UUID, lineId: UUID): Promise<PosSale> {
    await this.db.execute(
      "UPDATE pos_sale_lines SET status = ?, served_at = ? WHERE id = ?",
      ["served", new Date().toISOString(), lineId],
    );
    return this.findSaleById(saleId) as Promise<PosSale>;
  }

  async settleSale(input: SettlePosSaleInput): Promise<PosSale> {
    await this.db.execute(
      "UPDATE pos_sales SET status = ?, closed_at = ? WHERE id = ?",
      ["paid", new Date().toISOString(), input.sale_id],
    );
    return this.findSaleById(input.sale_id) as Promise<PosSale>;
  }

  async listTables(): Promise<Paginated<PosTable>> {
    const rows = await this.db.getAll<PosTable>(
      "SELECT * FROM pos_tables ORDER BY number ASC LIMIT 200",
    );
    return { items: rows, nextCursor: null };
  }

  async *watchTables(): AsyncIterable<PosTable[]> {
    for await (const rows of this.db.watch(
      "SELECT * FROM pos_tables ORDER BY number ASC",
      [],
    )) {
      yield rows as unknown as PosTable[];
    }
  }

  async listLines(saleId: UUID): Promise<PosSaleLine[]> {
    const rows = await this.db.getAll<PosSaleLine>(
      "SELECT * FROM pos_sale_lines WHERE sale_id = ? ORDER BY created_at ASC",
      [saleId],
    );
    return rows;
  }
}