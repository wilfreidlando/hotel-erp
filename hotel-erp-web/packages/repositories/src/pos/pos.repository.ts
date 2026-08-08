/**
 * POS (Module 19) repository contract — see ReservationsRepository for
 * the ADR-0014 §3.5 contract rationale.
 *
 * The offline-first PowerSync implementation supports both the
 * back-office (read-mostly) and the restaurant / bar terminals
 * (write-heavy, intermittently offline).
 */
import type {
  OpenPosSaleInput,
  PosSale,
  PosSaleLine,
  PosTable,
  SettlePosSaleInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface PosRepository {
  // ---- Sales -------------------------------------------------------------
  findSaleById(id: UUID): Promise<PosSale | null>;
  listSales(query?: Query<PosSale>): Promise<Paginated<PosSale>>;
  watchSales(query?: Query<PosSale>): AsyncIterable<PosSale[]>;
  openSale(input: OpenPosSaleInput): Promise<PosSale>;
  voidLine(lineId: UUID, reason: string): Promise<PosSale>;
  sendLineToKitchen(saleId: UUID, lineId: UUID): Promise<PosSale>;
  markLineServed(saleId: UUID, lineId: UUID): Promise<PosSale>;
  settleSale(input: SettlePosSaleInput): Promise<PosSale>;

  // ---- Tables ------------------------------------------------------------
  listTables(query?: Query<PosTable>): Promise<Paginated<PosTable>>;
  watchTables(query?: Query<PosTable>): AsyncIterable<PosTable[]>;

  // ---- Lines (low-level, used by PowerSync optimistic merges) -------------
  listLines(saleId: UUID): Promise<PosSaleLine[]>;
}