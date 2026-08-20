/**
 * PowerSync (offline-first) implementation of `MaintenanceRepository`.
 * Used by the maintenance back-office + the technician terminal.
 *
 * Sprint F1-T2 bis — adds the state-machine mutations
 * (start / resolve / close / cancel) via local writes + pending_mutations.
 *
 * Chantier 5, Lot 5 — deux correctifs :
 *   1. Les endpoints ciblaient `/maintenance-tickets/*` (sans le
 *      préfixe `establishment/`) — la route legacy documentée par
 *      `routes/api.php` lui-même comme sans `ScopeToCurrentEstablishment`.
 *      `TenantScope` refuse alors toute lecture/écriture (échec
 *      systématique, jamais une fuite). Corrigé vers la route
 *      canonique — la remontée n'avait jamais réellement atteint le
 *      serveur jusqu'ici, malgré la mise en file déjà correcte.
 *   2. `create()` manquait (M16-É5) — seules les transitions d'état
 *      étaient exposées, jamais l'ouverture elle-même.
 */
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { MaintenanceTicket, OpenMaintenanceTicketInput, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";
import type { MaintenanceRepository } from "./maintenance.repository";

interface MaintenanceRow {
  id: string;
  establishment_id: string;
  room_id: string | null;
  category: string | null;
  is_critical: number;
  title: string;
  description: string;
  status: string;
  priority: string;
  opened_by_user_id: string | null;
  assigned_to_user_id: string | null;
  closed_by_user_id: string | null;
  resolution_note: string | null;
  opened_at: string;
  resolved_at: string | null;
  closed_at: string | null;
  lamport_seq: number;
  created_offline: number;
}

interface PowerSyncMaintenanceRepositoryOptions {
  terminalId?: string;
}

export class PowerSyncMaintenanceRepository implements MaintenanceRepository {
  private readonly terminalId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncMaintenanceRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
  }

  async findById(id: UUID): Promise<MaintenanceTicket | null> {
    const row = await this.db.getOptional<MaintenanceRow>(
      "SELECT * FROM maintenance_tickets WHERE id = ?",
      [id],
    );
    if (!row) return null;
    // PowerSync rows are a projection of the server table — the
    // missing fields (opened_by_user_id, …) are filled in by the
    // backend on the next sync. Cast through `unknown` because
    // TypeScript can't see through SQLite's column subset.
    return row as unknown as MaintenanceTicket;
  }

  async list(query?: Query<MaintenanceTicket>): Promise<Paginated<MaintenanceTicket>> {
    let sql = "SELECT * FROM maintenance_tickets";
    const params: unknown[] = [];
    const f = query?.filter as Partial<MaintenanceTicket> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    if (f?.status) {
      sql += " AND status = ?";
      params.push(f.status);
    }
    sql += " ORDER BY opened_at DESC";
    if (query?.limit) {
      sql += " LIMIT ?";
      params.push(query.limit);
    }
    const rows = (await this.db.getAll(sql, params)) as unknown as MaintenanceRow[];
    return { items: rows as unknown as MaintenanceTicket[], nextCursor: null };
  }

  async *watch(query?: Query<MaintenanceTicket>): AsyncIterable<MaintenanceTicket[]> {
    let sql = "SELECT * FROM maintenance_tickets";
    const params: unknown[] = [];
    const f = query?.filter as Partial<MaintenanceTicket> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    sql += " ORDER BY opened_at DESC";
    for await (const rows of this.db.watch(sql, params)) {
      yield (rows as unknown as MaintenanceRow[]) as unknown as MaintenanceTicket[];
    }
  }

  // =====================================================================
  // Create (chantier 5, Lot 5 — M16-É5)
  // =====================================================================

  async create(input: OpenMaintenanceTicketInput): Promise<MaintenanceTicket> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    const ticketId = input.id ?? mintIdempotencyKey();
    const now = new Date().toISOString();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        `INSERT INTO maintenance_tickets
           (id, room_id, establishment_id, status, priority, category,
            is_critical, title, description, opened_by_user_id,
            assigned_to_user_id, opened_at, lamport_seq, created_offline)
         VALUES (?, ?, (SELECT establishment_id FROM rooms WHERE id = ?), 'OPEN', ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)`,
        [
          ticketId,
          input.room_id,
          input.room_id,
          input.priority ?? "NORMAL",
          input.category ?? null,
          input.is_critical ? 1 : 0,
          input.title,
          input.description,
          this.terminalId,
          input.assigned_to_user_id ?? null,
          now,
        ],
      );
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, (SELECT establishment_id FROM rooms WHERE id = ?), ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          input.room_id,
          this.terminalId,
          "/establishment/maintenance-tickets",
          "POST",
          JSON.stringify({ ...input, id: ticketId, idempotency_key: idempotencyKey }),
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

    return (await this.findById(ticketId))!;
  }

  // =====================================================================
  // State-machine mutations (Sprint F1-T2 bis)
  // =====================================================================

  private async transition(
    id: UUID,
    nextStatus: string,
    endpoint: string,
    payload: Record<string, unknown>,
  ): Promise<MaintenanceTicket> {
    const idemKey = mintIdempotencyKey();
    const now = new Date().toISOString();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE maintenance_tickets SET status = ?, lamport_seq = lamport_seq + 1 WHERE id = ?",
        [nextStatus, id],
      );
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, (SELECT establishment_id FROM maintenance_tickets WHERE id = ?), ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          id,
          this.terminalId,
          endpoint,
          "POST",
          JSON.stringify({ ...payload, idempotency_key: idemKey }),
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

    const ticket = await this.findById(id);
    if (!ticket) throw new Error(`Ticket ${id} not found after ${endpoint}`);
    return ticket;
  }

  async start(input: { id: UUID; actor_id?: string }): Promise<MaintenanceTicket> {
    return this.transition(input.id, "IN_PROGRESS", `/establishment/maintenance-tickets/${input.id}/start`, {
      actor_id: input.actor_id,
    });
  }

  async resolve(input: { id: UUID; resolution: string; actor_id?: string }): Promise<MaintenanceTicket> {
    return this.transition(input.id, "RESOLVED", `/establishment/maintenance-tickets/${input.id}/resolve`, {
      resolution: input.resolution,
      actor_id: input.actor_id,
    });
  }

  async close(input: { id: UUID; actor_id?: string }): Promise<MaintenanceTicket> {
    return this.transition(input.id, "CLOSED", `/establishment/maintenance-tickets/${input.id}/close`, {
      actor_id: input.actor_id,
    });
  }

  async cancel(input: { id: UUID; reason?: string; actor_id?: string }): Promise<MaintenanceTicket> {
    return this.transition(input.id, "CANCELLED", `/establishment/maintenance-tickets/${input.id}/cancel`, {
      reason: input.reason,
      actor_id: input.actor_id,
    });
  }

  async updateStatus(input: {
    id: UUID;
    status: MaintenanceTicket["status"];
    actor_id?: string;
  }): Promise<MaintenanceTicket> {
    return this.transition(
      input.id,
      input.status,
      `/establishment/maintenance-tickets/${input.id}/update-status`,
      { status: input.status, actor_id: input.actor_id },
    );
  }
}
