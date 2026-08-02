/**
 * PowerSync (offline-first) implementation of `ReservationsRepository`.
 * Reads from the local SQLite bucket maintained by PowerSync; the
 * server pushes deltas via the sync protocol.
 *
 * `lamport_seq` is used for Last-Write-Wins (LWW) on the client
 * (ADR-0004) when concurrent writes happen on different terminals
 * (e.g. two reception desks editing the same booking).
 *
 * Sprint F1-T4 — mutations check-in / check-out / no-show write
 * locally first (with lamport_seq++), then the sync engine replays
 * them against the backend once the network is restored.
 */
import type {
  Reservation,
  ReservationStatus,
  UUID,
} from "@hotel-erp/domain-types";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/utils";
import type { Paginated, Query } from "../core/repository";
import type { ReservationsRepository } from "./reservations.repository";

interface ReservationRow extends Reservation {
  id: string;
  establishment_id: string;
}

interface PowerSyncReservationsRepositoryOptions {
  terminalId?: string;
}

export class PowerSyncReservationsRepository implements ReservationsRepository {
  private readonly terminalId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncReservationsRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
  }

  async findById(id: UUID): Promise<Reservation | null> {
    const row = await this.db.getOptional<ReservationRow>(
      "SELECT * FROM reservations WHERE id = ?",
      [id],
    );
    return row ?? null;
  }

  async list(query?: Query<Reservation>): Promise<Paginated<Reservation>> {
    let sql = "SELECT * FROM reservations";
    const params: unknown[] = [];
    const f = query?.filter as Partial<Reservation> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    if (f?.status) {
      sql += " AND status = ?";
      params.push(f.status);
    }
    sql += " ORDER BY check_in_date DESC";
    if (query?.limit) {
      sql += " LIMIT ?";
      params.push(query.limit);
    }
    const rows = (await this.db.getAll(sql, params)) as unknown as ReservationRow[];
    return { items: rows as unknown as Reservation[], nextCursor: null };
  }

  async *watch(query?: Query<Reservation>): AsyncIterable<Reservation[]> {
    let sql = "SELECT * FROM reservations";
    const params: unknown[] = [];
    const f = query?.filter as Partial<Reservation> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    sql += " ORDER BY check_in_date DESC";
    for await (const rows of this.db.watch(sql, params)) {
      yield (rows as unknown as ReservationRow[]) as unknown as Reservation[];
    }
  }

  /**
   * Check-in a reservation. Writes the new status locally with
   * lamport_seq++ so the row passes the server's LWW check on sync.
   * Also queues a `pending_mutations` row so the sync engine knows
   * to POST `/reservations/{id}/check-in` when online.
   */
  async checkIn(args: {
    id: UUID;
    room_id: UUID;
    idempotency_key?: string;
    expected_check_out_time?: string;
  }): Promise<Reservation> {
    const idemKey = args.idempotency_key ?? mintIdempotencyKey();
    const now = new Date().toISOString();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE reservations SET status = ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
        ["CHECKED_IN", now, args.id],
      );

      // F1-T4 — queue the mutation for sync replay
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          "unknown", // filled by sync engine from the row
          this.terminalId,
          `/reservations/${args.id}/check-in`,
          "POST",
          JSON.stringify({
            room_id: args.room_id,
            expected_check_out_time: args.expected_check_out_time,
            idempotency_key: idemKey,
          }),
          idemKey,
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

    const row = await this.findById(args.id);
    if (!row) throw new Error(`Reservation ${args.id} not found after checkIn`);
    return row;
  }

  /**
   * Check-out: same pattern. Backend idempotency_key ensures replay
   * safety when network comes back.
   */
  async checkOut(args: {
    id: UUID;
    idempotency_key?: string;
    notes?: string;
  }): Promise<Reservation> {
    const idemKey = args.idempotency_key ?? mintIdempotencyKey();
    const now = new Date().toISOString();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE reservations SET status = ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
        ["CHECKED_OUT", now, args.id],
      );
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          "unknown",
          this.terminalId,
          `/reservations/${args.id}/check-out`,
          "POST",
          JSON.stringify({
            notes: args.notes,
            idempotency_key: idemKey,
          }),
          idemKey,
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

    const row = await this.findById(args.id);
    if (!row) throw new Error(`Reservation ${args.id} not found after checkOut`);
    return row;
  }

  async markNoShow(args: {
    id: UUID;
    reason: string;
    idempotency_key?: string;
  }): Promise<Reservation> {
    const idemKey = args.idempotency_key ?? mintIdempotencyKey();
    const now = new Date().toISOString();

    await this.db.execute(
      "UPDATE reservations SET status = ?, notes = COALESCE(notes, '') || ?, lamport_seq = lamport_seq + 1, updated_at = ? WHERE id = ?",
      ["NO_SHOW", `[no-show] ${args.reason}\n`, now, args.id],
    );
    await this.db.execute(
      "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
      [
        mintIdempotencyKey(),
        "unknown",
        this.terminalId,
        `/reservations/${args.id}/no-show`,
        "POST",
        JSON.stringify({ reason: args.reason, idempotency_key: idemKey }),
        idemKey,
        now,
        0,
        "pending",
      ],
    );

    const row = await this.findById(args.id);
    if (!row) throw new Error(`Reservation ${args.id} not found after markNoShow`);
    return row;
  }
}