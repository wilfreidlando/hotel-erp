/**
 * PowerSync implementation of `RoomsRepository`.
 * Reads from / writes to the local SQLite mirror managed by PowerSync.
 *
 * Chantier 5, Lot 2 (ADR-0050 §2.1) : les écritures alimentent
 * désormais `pending_mutations`, comme les autres repositories — le
 * suivi natif PowerSync (`ps_crud`) continue de voir ces `UPDATE`
 * aussi, mais `uploadData()` le vide sans jamais l'envoyer (patch UI
 * optimiste uniquement). `pending_mutations` est l'unique file
 * réellement remontée, vers l'endpoint bulk existant
 * (`POST establishment/sync/rooms`, `SyncRoomsController`).
 */

import type { Room, RoomStatus, UUID } from "@hotel-erp/domain-types";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { Paginated, Query } from "../core/repository";
import type { RoomsRepository } from "./rooms.repository";

interface RoomRow extends Room {
  id: string;
  establishment_id: string;
  number: string;
  lamport_seq: number;
}

interface PowerSyncRoomsRepositoryOptions {
  terminalId?: string;
}

export class PowerSyncRoomsRepository implements RoomsRepository {
  private readonly terminalId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncRoomsRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
  }

  /**
   * Met en file la remontée d'une chambre vers l'endpoint bulk
   * (un seul élément dans le tableau `rooms` — le contrat accepte un
   * lot de taille 1 comme n'importe quel autre).
   */
  private async enqueueRoomSync(room: RoomRow): Promise<void> {
    const now = new Date().toISOString();
    await this.db.execute(
      "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
      [
        mintIdempotencyKey(),
        room.establishment_id,
        this.terminalId,
        "/establishment/sync/rooms",
        "POST",
        JSON.stringify({
          terminal_id: this.terminalId,
          rooms: [{
            id: room.id,
            number: room.number,
            status: room.status,
            blocked_reason: room.blocked_reason ?? null,
            blocked_until: room.blocked_until ?? null,
            notes: room.notes ?? null,
            lamport_seq: room.lamport_seq,
            synced_at: now,
            created_offline: true,
          }],
        }),
        mintIdempotencyKey(),
        now,
        0,
        "pending",
      ],
    );
  }

  /** Relit la chambre depuis SQLite pour construire une remontée fidèle à l'état local. */
  private async fetchRowOrThrow(id: UUID, context: string): Promise<RoomRow> {
    const row = await this.db.getOptional<RoomRow>("SELECT * FROM rooms WHERE id = ?", [id]);
    if (!row) throw new Error(`Room ${id} not found after ${context}`);
    return row;
  }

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
    await this.db.execute(
      "UPDATE rooms SET status = ?, notes = COALESCE(notes, '') || ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      [args.status, args.reason ? `[${new Date().toISOString()}] ${args.reason}\n` : "", new Date().toISOString(), args.id],
    );
    const row = await this.fetchRowOrThrow(args.id, "setStatus");
    await this.enqueueRoomSync(row);
    return row;
  }

  async block(args: { id: UUID; reason: string; until?: string }): Promise<Room> {
    await this.db.execute(
      "UPDATE rooms SET status = 'blocked', blocked_reason = ?, blocked_until = ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      ["MAINTENANCE", args.until ?? null, new Date().toISOString(), args.id],
    );
    const row = await this.fetchRowOrThrow(args.id, "block");
    await this.enqueueRoomSync(row);
    return row;
  }

  async unblock(args: { id: UUID; reason?: string }): Promise<Room> {
    await this.db.execute(
      "UPDATE rooms SET status = 'vacant_clean', blocked_reason = NULL, blocked_until = NULL, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      [new Date().toISOString(), args.id],
    );
    const row = await this.fetchRowOrThrow(args.id, "unblock");
    await this.enqueueRoomSync(row);
    return row;
  }
}
