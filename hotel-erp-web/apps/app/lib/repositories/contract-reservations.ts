/**
 * Reservation repository contract.
 *
 * Single source of truth for reservation data access. Two concrete
 * implementations live next to this file:
 *   - `HttpReservationsRepository` — talks to `/api/v1/reservations/*`.
 *   - `PowerSyncReservationsRepository` — reads from the local SQLite
 *     mirror managed by PowerSync; writes are queued for replay.
 *
 * Pages receive the repository from a React context (see
 * `lib/repositories/repository-provider.tsx`). Pages never import a
 * concrete repository.
 *
 * Conventions (same as `lib/repositories/contracts.ts`):
 *   - Methods return Promises that resolve with the domain shape
 *     (not the `{ data, meta }` envelope).
 *   - Methods take a single typed input object — no positional args
 *     past the second.
 *   - Errors are thrown as `ApiError`.
 */

import type {
  ApiResponse,
  AvailabilityQuery,
  AvailabilityResponse,
  CreateReservationInput,
  Guest,
  GuestMatch,
  PaginatedResult,
  Quote,
  QuoteRequest,
  Reservation,
  UpdateReservationInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { ListReservationAuditArgs } from "@hotel-erp/api-client";

export type { ListReservationAuditArgs, AvailabilityQuery, QuoteRequest };

/**
 * `CancelReservationInput` is referenced by the api-client but not yet
 * declared in `@hotel-erp/domain-types`. Locally-defined here until the
 * domain type lands.
 */
export interface CancelReservationInput {
  reason: string;
  /** True if the no-show/cancellation fee must still be charged. */
  charge_fee?: boolean;
  /** Free-text internal note for the audit trail. */
  internal_note?: string | null;
}

export interface ListReservationsArgs {
  establishment_id?: UUID;
  guest_id?: UUID;
  status?: Reservation["status"] | Reservation["status"][];
  source?: Reservation["source"];
  check_in_from?: string;
  check_in_to?: string;
  reference?: string;
  include_cancelled?: boolean;
  page?: number;
  per_page?: number;
}

export interface GetReservationArgs {
  id: UUID;
}

export interface GetReservationByReferenceArgs {
  reference: string;
}

export interface UpdateReservationArgs {
  id: UUID;
  input: UpdateReservationInput;
}

export interface CancelReservationArgs {
  id: UUID;
  input: CancelReservationInput;
}

export interface ConfirmReservationArgs {
  id: UUID;
}

export interface TakeGuaranteeArgs {
  id: UUID;
  amount: string;
  provider_reference: string;
}

export interface MarkNoShowArgs {
  id: UUID;
  reason?: string;
}

export interface ExtendStayArgs {
  id: UUID;
  new_check_out_date: string;
  reason?: string;
}

export interface TransferRoomArgs {
  id: UUID;
  to_room_id: UUID;
  reason: string;
}

export interface AvailabilityArgs extends AvailabilityQuery {}

export interface QuoteArgs extends QuoteRequest {}

export interface GetAuditArgs extends ListReservationAuditArgs {}

export interface SearchGuestsArgs {
  email?: string;
  phone?: string;
  last_name?: string;
  establishment_id?: UUID;
}

export interface GetGuestArgs {
  id: UUID;
}

export interface SyncReservationsArgs {
  reservations: unknown[];
  terminal_id?: string | null;
}

/**
 * Contract every reservation repository must satisfy.
 */
export interface ReservationsRepository {
  list(args?: ListReservationsArgs): Promise<PaginatedResult<Reservation>>;
  get(args: GetReservationArgs): Promise<Reservation>;
  getByReference(args: GetReservationByReferenceArgs): Promise<Reservation>;

  create(input: CreateReservationInput): Promise<Reservation>;
  update(args: UpdateReservationArgs): Promise<Reservation>;

  cancel(args: CancelReservationArgs): Promise<Reservation>;
  confirm(args: ConfirmReservationArgs): Promise<Reservation>;
  takeGuarantee(args: TakeGuaranteeArgs): Promise<Reservation>;
  markNoShow(args: MarkNoShowArgs): Promise<Reservation>;
  extend(args: ExtendStayArgs): Promise<Reservation>;
  transfer(args: TransferRoomArgs): Promise<Reservation>;

  availability(query: AvailabilityQuery): Promise<AvailabilityResponse>;
  quote(input: QuoteRequest): Promise<Quote>;
  audit(args: GetAuditArgs): Promise<Array<Record<string, unknown>>>;

  searchGuests(args: SearchGuestsArgs): Promise<GuestMatch[]>;
  getGuest(args: GetGuestArgs): Promise<Guest>;

  sync(payload: SyncReservationsArgs): Promise<unknown>;
}

/** Lookup helper — unwraps an envelope into the domain shape. */
export function unwrapData<T>(response: ApiResponse<T>): T {
  return response.data;
}