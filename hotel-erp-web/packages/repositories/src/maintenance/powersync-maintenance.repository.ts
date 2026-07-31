/**
 * PowerSync (offline-first) implementation of `MaintenanceRepository`.
 * Used by the maintenance back-office + the technician terminal.
 */
import type { MaintenanceTicket, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";
import type { MaintenanceRepository } from "./maintenance.repository";

interface PowerSyncDatabase {
  getAll<T>(sql: string, params?: unknown[]): Promise<T[]>;
  watch<T>(
    sql: string,
    params?: unknown[],
  ): AsyncIterable<T[]>;
}

interface MaintenanceRow {
  id: string;
  establishment_id: string;
  room_id: string | null;
  title: string;
  status: string;
  priority: string;
  opened_at: string;
  closed_at: string | null;
  lamport_seq: number;
  created_offline: number;
}

export class PowerSyncMaintenanceRepository implements MaintenanceRepository {
  constructor(private readonly db: PowerSyncDatabase) {}

  async findById(id: UUID): Promise<MaintenanceTicket | null> {
    const rows = await this.db.getAll<MaintenanceRow>(
      'SELECT * FROM maintenance_tickets WHERE id = ? LIMIT 1',
      [id],
    );
    return rows.length === 0 ? null : (rows[0] as unknown as MaintenanceTicket);
  }

  async list(
    query?: Query<MaintenanceTicket>,
  ): Promise<Paginated<MaintenanceTicket>> {
    const args: unknown[] = [];
    let where = '1=1';
    if (query?.filter?.status) {
      where += ' AND status = ?';
      args.push((query.filter as { status?: string }).status);
    }
    if (query?.limit !== undefined) {
      args.push(query.limit);
    }
    const sql = `SELECT * FROM maintenance_tickets WHERE ${where} ORDER BY opened_at DESC LIMIT ?`;
    const rows = await this.db.getAll<MaintenanceRow>(sql, args);
    return { items: rows as unknown as MaintenanceTicket[], nextCursor: null };
  }

  async *watch(
    query?: Query<MaintenanceTicket>,
  ): AsyncIterable<MaintenanceTicket[]> {
    const args: unknown[] = [];
    let where = '1=1';
    if (query?.filter?.status) {
      where += ' AND status = ?';
      args.push((query.filter as { status?: string }).status);
    }
    const sql = `SELECT * FROM maintenance_tickets WHERE ${where} ORDER BY opened_at DESC`;
    for await (const rows of this.db.watch<MaintenanceRow>(sql, args)) {
      yield rows as unknown as MaintenanceTicket[];
    }
  }
}