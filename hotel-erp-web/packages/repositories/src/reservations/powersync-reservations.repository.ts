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
  CreateReservationInput,
  Reservation,
  ReservationStatus,
  UUID,
} from "@hotel-erp/domain-types";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { Paginated, Query } from "../core/repository";
import type { ReservationsRepository } from "./reservations.repository";

interface ReservationRow extends Reservation {
  id: string;
  establishment_id: string;
}

interface PowerSyncReservationsRepositoryOptions {
  terminalId?: string;
  /**
   * Chantier 5, Lot 7 — une réservation créée hors-ligne n'a, par
   * construction, aucune ligne existante d'où déduire son
   * `establishment_id` par sous-requête (contrairement à un ticket de
   * maintenance, rattaché dès la saisie à une chambre). Le terminal
   * n'opère jamais que sur un seul établissement à la fois
   * (`session.establishmentId`) — fourni explicitement ici.
   */
  establishmentId?: string;
}

export class PowerSyncReservationsRepository implements ReservationsRepository {
  private readonly terminalId: string;
  private readonly establishmentId: string;

  constructor(
    private readonly db: AbstractPowerSyncDatabase,
    options: PowerSyncReservationsRepositoryOptions = {},
  ) {
    this.terminalId = options.terminalId ?? "unknown-terminal";
    this.establishmentId = options.establishmentId ?? "unknown-establishment";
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
   * Chantier 5, Lot 7 (M9-É8) — création hors-ligne. Écrit la ligne
   * locale (état optimiste) puis met en file la remontée réelle vers
   * `POST establishment/reservations`, qui revalide la disponibilité
   * de la catégorie à l'arrivée (ADR-0050, M9-6/M9-7) — un rejet
   * possible n'est jamais absorbé silencieusement par la file.
   */
  async create(input: CreateReservationInput): Promise<Reservation> {
    const idemKey = input.idempotency_key ?? mintIdempotencyKey();
    const id = input.id ?? mintIdempotencyKey();
    const now = new Date().toISOString();
    const checkIn = new Date(input.check_in_date);
    const checkOut = new Date(input.check_out_date);
    // Approximation optimiste, seule exception documentée à la règle
    // « NightCalculator est la seule classe qui calcule une nuitée » :
    // le calcul heures-aware réel (heures d'arrivée/départ configurées
    // par l'établissement) vit côté serveur et n'est pas joignable
    // hors-ligne. `Math.ceil` (pas `Math.round`) pour rester du même
    // côté d'arrondi que `NightCalculator::calculate()` et minimiser
    // l'écart avec la revalidation serveur au moment de la remontée.
    const nights = Math.max(
      1,
      Math.ceil((checkOut.getTime() - checkIn.getTime()) / (1000 * 60 * 60 * 24)),
    );
    // Chantier 22 (M9-É14) — corrigé : repli sur "EUR" en dur retiré,
    // incompatible avec le marché cible (Cameroun/XAF, D-027). Même
    // mécanisme que `PowerSyncPosRepository.openSale()` : la devise
    // réelle vient de la table locale `establishments` (répliquée par
    // PowerSync), jamais d'une constante inventée.
    const est = await this.db.getOptional<{ currency: string }>(
      "SELECT currency FROM establishments WHERE id = ?",
      [this.establishmentId],
    );

    await this.db.execute("BEGIN", []);
    try {
      await this.db.execute(
        `INSERT INTO reservations
           (id, establishment_id, reference, source, guest_id, guest_full_name,
            guest_email, guest_phone, guest_locale, guest_country_code, status,
            channel, check_in_date, check_out_date, nights, adults, children,
            infants, room_category_id, rate_plan_id, total_amount, tax_amount,
            currency, special_requests, metadata, idempotency_key, lamport_seq,
            created_offline, terminal_id, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'DRAFT', ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, ?, ?, 1, 1, ?, ?)`,
        [
          id,
          this.establishmentId,
          input.reference,
          input.source ?? "DIRECT",
          input.guest_id ?? null,
          input.guest_full_name,
          input.guest_email ?? null,
          input.guest_phone ?? null,
          input.guest_locale ?? "fr-FR",
          input.guest_country_code ?? null,
          input.channel ?? null,
          input.check_in_date,
          input.check_out_date,
          nights,
          input.adults ?? 1,
          input.children ?? 0,
          input.infants ?? 0,
          input.room_category_id ?? null,
          input.rate_plan_id ?? null,
          input.currency ?? est?.currency ?? "",
          input.special_requests ?? null,
          JSON.stringify(input.metadata ?? {}),
          idemKey,
          this.terminalId,
          now,
        ],
      );
      await this.db.execute(
        "INSERT INTO pending_mutations (id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
          mintIdempotencyKey(),
          this.establishmentId,
          this.terminalId,
          "/establishment/reservations",
          "POST",
          JSON.stringify({ ...input, id, idempotency_key: idemKey, created_offline: true, terminal_id: this.terminalId }),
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

    const row = await this.findById(id);
    if (!row) throw new Error(`Reservation ${id} not found after create`);
    return row;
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
          this.establishmentId,
          this.terminalId,
          `/establishment/reservations/${args.id}/check-in`,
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
          this.establishmentId,
          this.terminalId,
          `/establishment/reservations/${args.id}/check-out`,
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
        this.establishmentId,
        this.terminalId,
        `/establishment/reservations/${args.id}/no-show`,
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