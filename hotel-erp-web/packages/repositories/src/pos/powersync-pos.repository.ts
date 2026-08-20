/**
 * PowerSync (offline-first) implementation of `PosRepository`.
 *
 * Chantier 5, Lot 4 — écritures rouvertes (D-067, ADR-0050) : chaque
 * mutation écrit d'abord en local (retour immédiat, `.claude/rules/
 * interfaces.md`) puis met en file dans `pending_mutations`, rejouée
 * par `HttpBackend.uploadData()` vers l'endpoint en ligne existant —
 * aucun endpoint `/sync/pos` dédié, cinq opérations qui réutilisent
 * chacune la route déjà servie par `PosController` (même patron que
 * Folio, chantier 5 Lot 3 : investiguer avant de supposer une
 * granularité uniforme, ADR-0050 §2.2).
 *
 * `openSale` est la première écriture de ce chantier à créer une
 * entité entièrement nouvelle hors-ligne (Rooms/Reservations ne
 * mutent que des lignes existantes) : l'id est généré côté client
 * (UUIDv7, `mintIdempotencyKey()`) et porté par la ligne locale ET la
 * remontée, sinon elles divergent définitivement une fois
 * synchronisées.
 *
 * Hors périmètre de ce lot (le contrat `PosRepository` ne les expose
 * pas) : `addLine`, `applyAdjustment`, `splitSale`, `transferTable`,
 * `mergeSales`, `cancel` restent en ligne uniquement — pas une
 * régression, une frontière déjà posée avant ce chantier.
 */
import type {
  OpenPosSaleInput,
  PosLineStatus,
  PosSale,
  PosSaleChannel,
  PosSaleLine,
  PosSaleStatus,
  PosTable,
  SettlePosSaleInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { Paginated } from "../core/repository";
import type { PosRepository } from "./pos.repository";

interface PosSaleRow {
  id: string;
  establishment_id: string;
  number: string;
  table_id: string | null;
  folio_id: string | null;
  reservation_id: string | null;
  guest_id: string | null;
  guest_name: string | null;
  covers: number;
  channel: string;
  status: string;
  server_user_id: string;
  subtotal_cents: number;
  tax_total_cents: number;
  total_cents: number;
  paid_cents: number;
  balance_cents: number;
  tip_cents: number;
  currency: string;
  opened_at: string;
  closed_at: string | null;
  notes: string | null;
}

interface PosSaleLineRow {
  id: string;
  sale_id: string;
  item_id: string;
  item_name: string;
  item_sku: string | null;
  station: string | null;
  quantity: number;
  unit_price: number;
  amount: number;
  tax_rate: number;
  tax_amount: number;
  modifiers: string | null;
  notes: string | null;
  status: string;
  voided_reason: string | null;
  sent_at: string | null;
  prepared_at: string | null;
  served_at: string | null;
  voided_at: string | null;
}

function centsToDecimal(cents: number): string {
  return (cents / 100).toFixed(2);
}

interface PowerSyncPosRepositoryOptions {
  terminalId?: string;
  /** Utilisateur courant du terminal — porté par une vente ouverte hors-ligne. */
  userId?: string;
}

export class PowerSyncPosRepository implements PosRepository {
  private readonly terminalId: string;

  private readonly userId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncPosRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
    this.userId = options.userId ?? options.terminalId ?? "unknown-user";
  }

  async findSaleById(id: UUID): Promise<PosSale | null> {
    const row = await this.db.getOptional<PosSaleRow>(
      "SELECT * FROM pos_sales WHERE id = ?",
      [id],
    );
    return row ? this.hydrate(row, await this.linesFor(id)) : null;
  }

  async listSales(): Promise<Paginated<PosSale>> {
    const rows = await this.db.getAll<PosSaleRow>(
      "SELECT * FROM pos_sales ORDER BY opened_at DESC LIMIT 100",
    );
    const items = await Promise.all(rows.map(async (r) => this.hydrate(r, await this.linesFor(r.id))));
    return { items, nextCursor: null };
  }

  async *watchSales(): AsyncIterable<PosSale[]> {
    for await (const rows of this.db.watch(
      "SELECT * FROM pos_sales ORDER BY opened_at DESC",
      [],
    )) {
      const typed = rows as unknown as PosSaleRow[];
      yield await Promise.all(typed.map(async (r) => this.hydrate(r, await this.linesFor(r.id))));
    }
  }

  async openSale(input: OpenPosSaleInput): Promise<PosSale> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    const saleId = input.id ?? mintIdempotencyKey();
    const now = new Date().toISOString();
    const channel = input.channel ?? "DIRECT";
    const est = await this.db.getOptional<{ currency: string }>(
      "SELECT currency FROM establishments WHERE id = ?",
      [input.establishment_id],
    );

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        `INSERT INTO pos_sales
           (id, establishment_id, terminal_id, number, table_id, folio_id,
            reservation_id, guest_id, guest_name, channel, status,
            server_user_id, covers, subtotal_cents, tax_total_cents,
            total_cents, paid_cents, balance_cents, tip_cents, currency,
            opened_at, lamport_seq, created_offline)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', ?, ?, 0, 0, 0, 0, 0, 0, ?, ?, 1, 1)`,
        [
          saleId,
          input.establishment_id,
          this.terminalId,
          // Numérotation définitive assignée par le serveur — un
          // ticket émis hors-ligne n'a pas de numéro de séquence
          // global connaissable localement (zone ouverte M19-Q1,
          // `docs/01-metier/modules/M19-point-de-vente.md`).
          "",
          input.table_id ?? null,
          input.folio_id ?? null,
          input.reservation_id ?? null,
          input.guest_id ?? null,
          input.guest_name ?? null,
          channel,
          this.userId,
          input.covers ?? 1,
          est?.currency ?? "",
          now,
        ],
      );
      await this.enqueue(
        input.establishment_id,
        "/establishment/pos/sales",
        "POST",
        { ...input, id: saleId, idempotency_key: idempotencyKey },
        idempotencyKey,
        now,
      );
      await this.db.execute("COMMIT", []);
    } catch (e) {
      await this.db.execute("ROLLBACK", []);
      throw e;
    }

    return (await this.findSaleById(saleId))!;
  }

  async voidLine(lineId: UUID, reason: string): Promise<PosSale> {
    const line = await this.fetchLineOrThrow(lineId);
    const now = new Date().toISOString();
    const idempotencyKey = mintIdempotencyKey();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE pos_sale_lines SET status = 'voided', voided_at = ?, voided_reason = ? WHERE id = ?",
        [now, reason, lineId],
      );
      await this.enqueueViaSale(
        line.sale_id,
        `/establishment/pos/sales/${line.sale_id}/lines/${lineId}/void`,
        "POST",
        { reason },
        idempotencyKey,
        now,
      );
      await this.db.execute("COMMIT", []);
    } catch (e) {
      await this.db.execute("ROLLBACK", []);
      throw e;
    }

    return (await this.findSaleById(line.sale_id))!;
  }

  async sendLineToKitchen(saleId: UUID, lineId: UUID): Promise<PosSale> {
    const now = new Date().toISOString();
    const idempotencyKey = mintIdempotencyKey();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE pos_sale_lines SET status = 'sent_to_kitchen', sent_at = ? WHERE id = ?",
        [now, lineId],
      );
      await this.enqueueViaSale(
        saleId,
        `/establishment/pos/sales/${saleId}/lines/${lineId}/send-to-kitchen`,
        "POST",
        {},
        idempotencyKey,
        now,
      );
      await this.db.execute("COMMIT", []);
    } catch (e) {
      await this.db.execute("ROLLBACK", []);
      throw e;
    }

    return (await this.findSaleById(saleId))!;
  }

  async markLineServed(saleId: UUID, lineId: UUID): Promise<PosSale> {
    const now = new Date().toISOString();
    const idempotencyKey = mintIdempotencyKey();

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        "UPDATE pos_sale_lines SET status = 'served', served_at = ? WHERE id = ?",
        [now, lineId],
      );
      await this.enqueueViaSale(
        saleId,
        `/establishment/pos/sales/${saleId}/lines/${lineId}/serve`,
        "POST",
        {},
        idempotencyKey,
        now,
      );
      await this.db.execute("COMMIT", []);
    } catch (e) {
      await this.db.execute("ROLLBACK", []);
      throw e;
    }

    return (await this.findSaleById(saleId))!;
  }

  async settleSale(input: SettlePosSaleInput): Promise<PosSale> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    const now = new Date().toISOString();
    const payments = input.payments.map((p) => ({
      ...p,
      idempotency_key: p.idempotency_key ?? mintIdempotencyKey(),
    }));
    const paidCents = payments.reduce(
      (sum, p) => sum + Math.round(parseFloat(p.amount) * 100),
      0,
    );

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        `UPDATE pos_sales
           SET status = 'paid',
               paid_cents = paid_cents + ?,
               balance_cents = max(balance_cents - ?, 0),
               closed_at = ?
         WHERE id = ?`,
        [paidCents, paidCents, now, input.sale_id],
      );
      await this.enqueueViaSale(
        input.sale_id,
        `/establishment/pos/sales/${input.sale_id}/settle`,
        "POST",
        { payments, idempotency_key: idempotencyKey },
        idempotencyKey,
        now,
      );
      await this.db.execute("COMMIT", []);
    } catch (e) {
      await this.db.execute("ROLLBACK", []);
      throw e;
    }

    return (await this.findSaleById(input.sale_id))!;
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
    return this.linesFor(saleId);
  }

  // ---- helpers -----------------------------------------------------

  private async linesFor(saleId: UUID): Promise<PosSaleLine[]> {
    const rows = await this.db.getAll<PosSaleLineRow>(
      "SELECT * FROM pos_sale_lines WHERE sale_id = ? ORDER BY sort_order ASC",
      [saleId],
    );
    return rows.map((l) => ({
      id: l.id,
      sale_id: l.sale_id,
      item_id: l.item_id,
      item_name: l.item_name,
      item_sku: l.item_sku,
      station: l.station,
      quantity: l.quantity,
      unit_price: l.unit_price.toFixed(2),
      amount: l.amount.toFixed(2),
      tax_rate: l.tax_rate.toFixed(4),
      tax_amount: l.tax_amount.toFixed(2),
      modifiers: l.modifiers ? (JSON.parse(l.modifiers) as string[]) : [],
      notes: l.notes,
      status: l.status as PosLineStatus,
      sent_at: l.sent_at,
      prepared_at: l.prepared_at,
      served_at: l.served_at,
      voided_at: l.voided_at,
      voided_reason: l.voided_reason,
    }));
  }

  private hydrate(row: PosSaleRow, lines: PosSaleLine[]): PosSale {
    return {
      id: row.id,
      establishment_id: row.establishment_id,
      number: row.number,
      table_id: row.table_id,
      folio_id: row.folio_id,
      reservation_id: row.reservation_id,
      guest_id: row.guest_id,
      guest_name: row.guest_name,
      covers: row.covers,
      channel: row.channel as PosSaleChannel,
      status: row.status as PosSaleStatus,
      server_user_id: row.server_user_id,
      subtotal: centsToDecimal(row.subtotal_cents),
      discount_amount: "0.00",
      gratuity_amount: "0.00",
      tip_amount: centsToDecimal(row.tip_cents),
      tax_total: centsToDecimal(row.tax_total_cents),
      total: centsToDecimal(row.total_cents),
      paid_amount: centsToDecimal(row.paid_cents),
      balance: centsToDecimal(row.balance_cents),
      currency: row.currency,
      opened_at: row.opened_at,
      closed_at: row.closed_at,
      lines,
      notes: row.notes,
    };
  }

  private async fetchLineOrThrow(lineId: UUID): Promise<PosSaleLineRow> {
    const row = await this.db.getOptional<PosSaleLineRow>(
      "SELECT * FROM pos_sale_lines WHERE id = ?",
      [lineId],
    );
    if (!row) {
      throw new Error(`Ligne de vente ${lineId} introuvable localement.`);
    }
    return row;
  }

  /** File une mutation dont l'établissement est déjà connu directement. */
  private async enqueue(
    establishmentId: string,
    endpoint: string,
    method: string,
    payload: unknown,
    idempotencyKey: string,
    now: string,
  ): Promise<void> {
    await this.db.execute(
      `INSERT INTO pending_mutations
         (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        mintIdempotencyKey(),
        establishmentId,
        this.terminalId,
        endpoint,
        method,
        JSON.stringify(payload),
        idempotencyKey,
        now,
        0,
        "pending",
      ],
    );
  }

  /**
   * File une mutation dont l'établissement se résout via `sale_id` —
   * `pos_sale_lines` ne porte pas `establishment_id` en propre (ni
   * côté Postgres ni côté ce schéma), seulement joignable via
   * `sale_id` (même contrainte que `folio_lines`, chantier 5 Lot 3).
   * Toujours un paramètre lié, jamais interpolé dans le SQL.
   */
  private async enqueueViaSale(
    saleId: UUID,
    endpoint: string,
    method: string,
    payload: unknown,
    idempotencyKey: string,
    now: string,
  ): Promise<void> {
    await this.db.execute(
      `INSERT INTO pending_mutations
         (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status)
       VALUES (?, (SELECT establishment_id FROM pos_sales WHERE id = ?), ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        mintIdempotencyKey(),
        saleId,
        this.terminalId,
        endpoint,
        method,
        JSON.stringify(payload),
        idempotencyKey,
        now,
        0,
        "pending",
      ],
    );
  }
}
