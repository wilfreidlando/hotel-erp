/**
 * PowerSync (offline-first) implementation of `FoliosRepository`.
 *
 * Reads from + writes to the local SQLite mirror. Mutations are queued
 * in `pending_mutations` for replay against the backend once the
 * network is restored.
 *
 * Sprint F1-T2 — read paths + postCharge + recordPayment + close.
 * Uses `lamport_seq++` for LWW conflict resolution (ADR-0004).
 */
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { Folio, FolioLine, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";
import type { FoliosRepository } from "./folios.repository";

interface FolioRow extends Folio {
  id: string;
  establishment_id: string;
}

interface PowerSyncFoliosRepositoryOptions {
  terminalId?: string;
}

export class PowerSyncFoliosRepository implements FoliosRepository {
  private readonly terminalId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncFoliosRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
  }

  async findById(id: UUID): Promise<Folio | null> {
    const row = await this.db.getOptional<FolioRow>(
      "SELECT * FROM folios WHERE id = ?",
      [id],
    );
    return row ?? null;
  }

  async list(query?: Query<Folio>): Promise<Paginated<Folio>> {
    let sql = "SELECT * FROM folios";
    const params: unknown[] = [];
    const f = query?.filter as Partial<Folio> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    if (f?.reservation_id) {
      sql += " AND reservation_id = ?";
      params.push(f.reservation_id);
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
    const rows = (await this.db.getAll(sql, params)) as unknown as FolioRow[];
    return { items: rows as unknown as Folio[], nextCursor: null };
  }

  async *watch(query?: Query<Folio>): AsyncIterable<Folio[]> {
    let sql = "SELECT * FROM folios";
    const params: unknown[] = [];
    const f = query?.filter as Partial<Folio> | undefined;
    if (f?.establishment_id) {
      sql += " WHERE establishment_id = ?";
      params.push(f.establishment_id);
    }
    sql += " ORDER BY opened_at DESC";
    for await (const rows of this.db.watch(sql, params)) {
      yield (rows as unknown as FolioRow[]) as unknown as Folio[];
    }
  }

  async listLines(folioId: UUID): Promise<FolioLine[]> {
    const rows = await this.db.getAll<FolioLine>(
      "SELECT * FROM folio_lines WHERE folio_id = ? ORDER BY occurred_at DESC",
      [folioId],
    );
    return rows as unknown as FolioLine[];
  }

  async postCharge(input: {
    folio_id: UUID;
    description: string;
    quantity: number;
    unit_price_cents: number;
    tax_id?: UUID;
    source?: string;
    idempotency_key?: string;
  }): Promise<FolioLine> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    const lineId = mintIdempotencyKey();
    const totalCents = Math.round(input.unit_price_cents * input.quantity);
    const now = new Date().toISOString();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        `INSERT INTO folio_lines
           (id, folio_id, establishment_id, kind, source, description, quantity,
            unit_price_cents, total_cents, tax_id, occurred_at, lamport_seq,
            posted_by_user_id)
         VALUES (?, ?, (SELECT establishment_id FROM folios WHERE id = ?),
                 ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
        [
          lineId,
          input.folio_id,
          input.folio_id,
          "MANUAL",
          input.source ?? "MANUAL",
          input.description,
          input.quantity,
          input.unit_price_cents,
          totalCents,
          input.tax_id ?? null,
          now,
          1,
          this.terminalId,
        ],
      );

      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, (SELECT establishment_id FROM folios WHERE id = ?), ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          input.folio_id,
          this.terminalId,
          `/establishment/folios/${input.folio_id}/charges`,
          "POST",
          JSON.stringify({ ...input, idempotency_key: idempotencyKey }),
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

    return {
      id: lineId,
      folio_id: input.folio_id,
      establishment_id: "",
      kind: "MANUAL",
      source: input.source ?? "MANUAL",
      description: input.description,
      quantity: input.quantity,
      unit_price_cents: input.unit_price_cents,
      total_cents: totalCents,
      tax_id: input.tax_id ?? null,
      occurred_at: now,
    } as unknown as FolioLine;
  }

  async recordPayment(input: {
    folio_id: UUID;
    method: string;
    amount: number;
    currency: string;
    provider_reference?: string;
    idempotency_key?: string;
  }): Promise<{ balance_cents: number }> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    const now = new Date().toISOString();

    await this.db.execute("BEGIN", []);
    try {
      // Reduce balance by payment amount (in cents).
      const amountCents = Math.round(input.amount * 100);
      await this.db.execute(
        "UPDATE folios SET balance_cents = balance_cents - ?, lamport_seq = lamport_seq + 1 WHERE id = ?",
        [amountCents, input.folio_id],
      );
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, (SELECT establishment_id FROM folios WHERE id = ?), ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          input.folio_id,
          this.terminalId,
          `/establishment/folios/${input.folio_id}/payments`,
          "POST",
          JSON.stringify({ ...input, idempotency_key: idempotencyKey }),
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

    const folio = await this.findById(input.folio_id);
    return { balance_cents: folio?.balance_cents ?? 0 };
  }

  async close(folioId: UUID, idempotency_key?: string): Promise<Folio> {
    const idemKey = idempotency_key ?? mintIdempotencyKey();
    const now = new Date().toISOString();
    const folio = await this.findById(folioId);
    if (!folio) throw new Error(`Folio ${folioId} not found`);

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE folios SET status = 'CLOSED', closed_at = ?, closed_by_user_id = ?, lamport_seq = lamport_seq + 1 WHERE id = ?",
        [now, this.terminalId, folioId],
      );
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          folio.establishment_id,
          this.terminalId,
          `/establishment/folios/${folioId}/close`,
          "POST",
          JSON.stringify({ idempotency_key: idemKey }),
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

    return (await this.findById(folioId))!;
  }
}
