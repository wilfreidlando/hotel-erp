/**
 * PowerSync (offline-first) implementation of `ReservationsRepository`.
 * Reads from the local SQLite bucket maintained by PowerSync; the
 * server pushes deltas via the sync protocol.
 *
 * `lamport_seq` is used for Last-Write-Wins (LWW) on the client
 * (ADR-0004) when concurrent writes happen on different terminals
 * (e.g. two reception desks editing the same booking).
 */
import type { Reservation, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";
import type { ReservationsRepository } from "./reservations.repository";

interface PowerSyncDatabase {
  getAll<T>(sql: string, params?: unknown[]): Promise<T[]>;
  watch<T>(
    sql: string,
    params?: unknown[],
  ): AsyncIterable<T[]>;
}

interface ReservationRow {
  id: string;
  establishment_id: string;
  reference: string;
  status: string;
  check_in_date: string;
  check_out_date: string;
  nights: number;
  guest_id: string;
  guest_full_name: string;
  total_amount: number;
  currency: string;
  lamport_seq: number;
  created_offline: number;
  synced_at: string | null;
}

export class PowerSyncReservationsRepository implements ReservationsRepository {
  constructor(private readonly db: PowerSyncDatabase) {}

  async findById(id: UUID): Promise<Reservation | null> {
    const rows = await this.db.getAll<ReservationRow>(
      'SELECT * FROM reservations WHERE id = ? LIMIT 1',
      [id],
    );
    return rows.length === 0 ? null : (rows[0] as unknown as Reservation);
  }

  async list(query?: Query<Reservation>): Promise<Paginated<Reservation>> {
    const args: unknown[] = [];
    let where = '1=1';
    if (query?.filter?.status) {
      where += ' AND status = ?';
      args.push((query.filter as { status?: string }).status);
    }
    if (query?.limit !== undefined) {
      args.push(query.limit);
    }
    const sql = `SELECT * FROM reservations WHERE ${where} ORDER BY check_in_date DESC LIMIT ?`;
    const rows = await this.db.getAll<ReservationRow>(sql, args);
    return { items: rows as unknown as Reservation[], nextCursor: null };
  }

  async *watch(query?: Query<Reservation>): AsyncIterable<Reservation[]> {
    const args: unknown[] = [];
    let where = '1=1';
    if (query?.filter?.status) {
      where += ' AND status = ?';
      args.push((query.filter as { status?: string }).status);
    }
    const sql = `SELECT * FROM reservations WHERE ${where} ORDER BY check_in_date DESC`;
    for await (const rows of this.db.watch<ReservationRow>(sql, args)) {
      yield rows as unknown as Reservation[];
    }
  }
}