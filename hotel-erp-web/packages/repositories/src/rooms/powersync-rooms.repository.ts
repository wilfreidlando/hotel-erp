/**
 * PowerSync implementation of `RoomsRepository`.
 * Reads from / writes to the local SQLite mirror managed by PowerSync.
 * Writes are queued and replayed by the sync engine.
 */

import type { Room, RoomStatus, UUID } from "@hotel-erp/domain-types";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/utils";
import type { Paginated, Query } from "../core/repository";
import type { RoomsRepository } from "./rooms.repository";

interface RoomRow extends Room {
  id: string;
  establishment_id: string;
}

export class PowerSyncRoomsRepository implements RoomsRepository {
  constructor(private readonly db: AbstractPowerSyncDatabase) {}

  async findById(id: UUID): Promise<Room | null> {
    const row = await this.db.getOptional<RoomRow>(
      "SELECT * FROM rooms WHERE id = ?",
      [id],
    );
    return row ?? null;
  }

  async list(query?: Query<Room>): Promise<Paginated<Room>> {
    let sql = "SELECT * FROM rooms";
    const params: unknown[] = [];
    const f = query?.filter as Partial<Room> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    if (f?.status) {
      sql += " AND status = ?";
      params.push(f.status);
    }
    sql += " ORDER BY number ASC";
    if (query?.limit) {
      sql += " LIMIT ?";
      params.push(query.limit);
    }
    const rows = (await this.db.getAll(sql, params)) as unknown as RoomRow[];
    return { items: rows as unknown as Room[], nextCursor: null };
  }

  async *watch(query?: Query<Room>): AsyncIterable<Room[]> {
    let sql = "SELECT * FROM rooms";
    const params: unknown[] = [];
    const f = query?.filter as Partial<Room> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    sql += " ORDER BY number ASC";
    for await (const rows of this.db.watch(sql, params)) {
      yield (rows as unknown as RoomRow[]) as unknown as Room[];
    }
  }

  async setStatus(args: { id: UUID; status: RoomStatus; reason?: string }): Promise<Room> {
    const id = mintIdempotencyKey();
    await this.db.execute(
      "UPDATE rooms SET status = ?, notes = COALESCE(notes, '') || ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      [args.status, args.reason ? `[${new Date().toISOString()}] ${args.reason}\n` : "", new Date().toISOString(), args.id],
    );
    const row = await this.findById(args.id);
    if (!row) throw new Error(`Room ${args.id} not found after setStatus`);
    return row;
  }

  async block(args: { id: UUID; reason: string; until?: string }): Promise<Room> {
    await this.db.execute(
      "UPDATE rooms SET status = 'blocked', blocked_reason = ?, blocked_until = ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      ["MAINTENANCE", args.until ?? null, new Date().toISOString(), args.id],
    );
    const row = await this.findById(args.id);
    if (!row) throw new Error(`Room ${args.id} not found after block`);
    return row;
  }

  async unblock(args: { id: UUID; reason?: string }): Promise<Room> {
    await this.db.execute(
      "UPDATE rooms SET status = 'vacant_clean', blocked_reason = NULL, blocked_until = NULL, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      [new Date().toISOString(), args.id],
    );
    const row = await this.findById(args.id);
    if (!row) throw new Error(`Room ${args.id} not found after unblock`);
    return row;
  }
}
