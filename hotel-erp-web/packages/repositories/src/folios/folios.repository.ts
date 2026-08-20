/**
 * Folios repository contract.
 *
 * Sprint F1-T2 — PowerSync + HTTP implementations so the (terminal) UI
 * can list folios + post charges + record payments offline.
 *
 * ADR-0014 §3.5: every page / hook consumes data through a
 * `Repository` interface. The concrete implementation is chosen once
 * per route group (backoffice → HTTP, terminal → PowerSync).
 */
import type { Folio, FolioLine, FolioStatus, UUID } from "@hotel-erp/domain-types";
import type { ObservableRepository, Query, Repository } from "../core/repository";

export interface FoliosRepository extends Repository<Folio, UUID>, ObservableRepository<Folio> {
  /**
   * Read the lines of a folio (charges + payments merged).
   * PowerSync impl joins `folios` + `folio_lines` from the local
   * SQLite. HTTP impl calls `GET /folios/{id}/lines`.
   */
  listLines(folioId: UUID): Promise<FolioLine[]>;

  /**
   * Post a manual charge (e.g. minibar, spa) to an OPEN folio. The
   * PowerSync impl writes locally + queues a sync mutation; the HTTP
   * impl posts directly.
   */
  postCharge(input: {
    folio_id: UUID;
    description: string;
    quantity: number;
    unit_price_cents: number;
    tax_id?: UUID;
    source?: string;
    idempotency_key?: string;
  }): Promise<FolioLine>;

  /**
   * Record a payment against the folio. See backend PostPaymentAction.
   */
  recordPayment(input: {
    folio_id: UUID;
    method: string;
    amount: number;
    currency: string;
    provider_reference?: string;
    idempotency_key?: string;
  }): Promise<{ balance_cents: number }>;

  /**
   * Close the folio (only succeeds when balance_cents === 0).
   * Backend throws FolioNotBalancedException → mapped to 409.
   */
  close(folioId: UUID, idempotency_key?: string): Promise<Folio>;
}

/** Helper used by the UI to decide which actions to show on the folio. */
export function availableFolioStatusActions(status: FolioStatus): {
  postCharge: boolean;
  recordPayment: boolean;
  close: boolean;
  reopen: boolean;
} {
  return {
    postCharge: status === "OPEN",
    recordPayment: status === "OPEN",
    close: status === "OPEN",
    reopen: status === "CLOSED" || status === "CANCELLED",
  };
}
