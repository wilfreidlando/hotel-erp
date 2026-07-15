/**
 * Repository contracts — the boundary between the UI and the data layer.
 *
 * ## Why this exists (Vol.3 §10.2)
 *
 * Every page / hook consumes data through a `Repository` interface.
 * The concrete implementation is chosen once per route group:
 *
 *   - `(backoffice)` → `HttpRoomsRepository`  (online, TanStack Query)
 *   - `(terminal)`   → `PowerSyncRoomsRepository` (offline-first)
 *
 * Pages never import a concrete repository. They receive the
 * `RoomsRepository` via React context and stay unaware of whether
 * the data is local (IndexedDB / SQLite / PowerSync bucket) or remote
 * (Laravel API).
 *
 * ## Conventions
 *
 *   - Repository methods return Promises that resolve with the domain
 *     shape (not the `{ data, meta }` envelope). Adapters unwrap the
 *     envelope internally — pages should not need to know about it.
 *   - Methods take a single typed input object (`ListRoomsArgs`,
 *     `CreateRoomArgs`, …) — no positional args past the second.
 *   - Errors are thrown as `ApiError` from `@hotel-erp/domain-types`.
 *     Pages catch and forward to their own error UI.
 */

import type {
  ApiResponse,
  AssignRoomInput,
  BlockRoomInput,
  CleaningBoardResponse,
  CartographyResponse,
  CreateRoomInput,
  ListRoomsParams,
  PaginatedResult,
  Room,
  RoomRackResponse,
  RoomStatusHistoryEntry,
  SetRoomStatusInput,
  UpdateRoomInput,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListRoomsArgs extends ListRoomsParams {}

export interface GetRoomArgs {
  id: UUID;
}

export interface SetRoomStatusArgs {
  id: UUID;
  input: SetRoomStatusInput;
}

export interface BlockRoomArgs {
  id: UUID;
  input: BlockRoomInput;
}

export interface AssignRoomArgs {
  id: UUID;
  input: AssignRoomInput;
}

export interface GetRoomRackArgs {
  establishment_id: UUID;
  date?: string;
  floor?: number;
}

export interface GetCleaningBoardArgs {
  establishment_id: UUID;
  date?: string;
}

export interface GetCartographyArgs {
  establishment_id: UUID;
  floor?: number;
}

export interface GetRoomHistoryArgs {
  id: UUID;
  limit?: number;
}

/**
 * Single source of truth for room data access.
 *
 * Two concrete implementations live next to this file:
 *   - `HttpRoomsRepository` — talks to `/api/v1/rooms/*` over HTTP.
 *   - `PowerSyncRoomsRepository` — reads from the local SQLite mirror
 *     managed by PowerSync; writes are queued for replay.
 *
 * Pages receive the repository from a React context (see
 * `lib/repositories/RepositoryProvider.tsx`).
 */
export interface RoomsRepository {
  list(args?: ListRoomsArgs): Promise<PaginatedResult<Room>>;
  get(args: GetRoomArgs): Promise<Room>;
  create(input: CreateRoomInput): Promise<Room>;
  update(args: { id: UUID; input: UpdateRoomInput }): Promise<Room>;

  setStatus(args: SetRoomStatusArgs): Promise<Room>;
  block(args: BlockRoomArgs): Promise<Room>;
  unblock(args: { id: UUID; reason?: string | null }): Promise<Room>;
  assign(args: AssignRoomArgs): Promise<Room>;
  markHousekeepingDone(args: { id: UUID }): Promise<Room>;

  rack(args: GetRoomRackArgs): Promise<RoomRackResponse>;
  cleaningBoard(args: GetCleaningBoardArgs): Promise<CleaningBoardResponse>;
  cartography(args: GetCartographyArgs): Promise<CartographyResponse>;

  history(args: GetRoomHistoryArgs): Promise<RoomStatusHistoryEntry[]>;
}

/** Lookup helper — wraps an ApiResponse and returns the unwrapped domain shape. */
export function unwrap<T>(response: ApiResponse<T>): T {
  return response.data;
}
