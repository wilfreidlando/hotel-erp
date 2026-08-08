/**
 * Module 2 — Room Management domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Room/` and the enums in
 * `hotel-erp-api/app/Domain/Room/Models/`.
 *
 * Naming convention: values are snake_case to match the JSON wire
 * format. TypeScript case names are SCREAMING_SNAKE_CASE for the
 * PHP-style enum cases.
 */

import type { ISODateString, UUID } from "./common";

/**
 * SCREAMING_SNAKE_CASE — must match `RoomStatus` enum cases in PHP
 * and the wire format produced by `RoomResource`. The legacy
 * snake_case values (`vacant_clean`, …) are kept as deprecated aliases
 * on {@link RoomStatusLegacy} for back-compat with older UI code.
 *
 * Order is the canonical "rack" order (clean → dirty → occupied → blocked).
 */
export type RoomStatus =
  | "VACANT_CLEAN"
  | "VACANT_DIRTY"
  | "OCCUPIED_CLEAN"
  | "OCCUPIED_DIRTY"
  | "VACANT_INSPECTED"
  | "BLOCKED"
  | "OUT_OF_SERVICE"
  | "OUT_OF_ORDER";

/** Legacy snake_case aliases — kept for back-compat with pages written
 *  against the older `domain-types` declaration. */
export type RoomStatusLegacy =
  | "vacant_clean"
  | "vacant_dirty"
  | "occupied_clean"
  | "occupied_dirty"
  | "inspected"
  | "blocked"
  | "out_of_service"
  | "out_of_order";

/** Tints used by the room rack grid (Tailwind-friendly hex). */
export const ROOM_STATUS_TINTS: Record<RoomStatus, string> = {
  VACANT_CLEAN: "bg-green-50 text-green-800 border-green-200",
  VACANT_DIRTY: "bg-amber-50 text-amber-900 border-amber-200",
  OCCUPIED_CLEAN: "bg-blue-50 text-blue-900 border-blue-200",
  OCCUPIED_DIRTY: "bg-rose-50 text-rose-900 border-rose-200",
  VACANT_INSPECTED: "bg-teal-50 text-teal-800 border-teal-200",
  BLOCKED: "bg-purple-50 text-purple-900 border-purple-200",
  OUT_OF_SERVICE: "bg-gray-100 text-gray-700 border-gray-300",
  OUT_OF_ORDER: "bg-gray-200 text-gray-800 border-gray-400",
};

/** SCREAMING_SNAKE_CASE — matches `RoomBedType` enum cases in PHP. */
export type RoomBedType = "SINGLE" | "DOUBLE" | "TWIN" | "QUEEN" | "KING" | "SUITE";

export type SmokingPolicy = "SMOKING" | "NON_SMOKING";
export type ViewType = "SEA" | "MOUNTAIN" | "CITY" | "GARDEN" | "POOL" | "INTERIOR";

/** SCREAMING_SNAKE_CASE — matches `BlockReason` enum cases in PHP. */
export type BlockReason =
  | "VIP_RESERVATION"
  | "MAINTENANCE"
  | "DEEP_CLEANING"
  | "RENOVATION"
  | "OUT_OF_ORDER"
  | "OTHER";

/** Room resource shape returned by the API. */
export interface Room {
  id: UUID;
  establishment_id: UUID;
  /** FK to `room_categories.id` — null if the room is uncategorised. */
  room_category_id: UUID | null;
  /** Nested room category (when loaded). */
  category?: RoomCategorySummary | null;
  number: string;
  floor: number | null;
  building: string | null;
  wing: string | null;
  area_sqm: number | null;
  max_occupancy: number;
  bed_type: RoomBedType;
  bed_type_label?: string;
  status: RoomStatus;
  status_label?: string;
  status_color?: string;
  is_available?: boolean;
  is_occupied?: boolean;
  is_blocked?: boolean;
  smoking_policy: SmokingPolicy;
  view_type: ViewType;
  /** Free-text note from housekeeping / reception. May contain PII — sanitise on render. */
  notes: string | null;
  /** Accessibility flags (Vol.1 §Module 2 — PMR, sensory impairments). */
  is_pmr_accessible: boolean;
  is_hearing_impaired_friendly: boolean;
  is_visual_impaired_friendly: boolean;
  accessibility_notes: Record<string, unknown> | null;
  /** Joining room — null when the room is not part of a connecting pair. */
  connecting_room_id: UUID | null;
  bed_configuration: Array<{ type: string; count: number }> | null;
  /** Floor-plan coordinates (used by the cartography view). */
  floor_plan_x: number | null;
  floor_plan_y: number | null;
  floor_plan_rotation: number | null;
  last_housekeeping_at: ISODateString | null;
  housekeeping_minutes_required: number;
  /** Marked as VIP-only — reception can assign only VIP-flagged guests. */
  vip_only: boolean;
  /** Computed — the number of maintenance tickets currently blocking this room. */
  open_maintenance_tickets: number;
  /** Aggregated revenue over the lifetime of this room. */
  lifetime_revenue: string;
  /** Set when status is `out_of_order` — required by Vol.1 §Module 2. */
  expected_return_at: ISODateString | null;
  blocked_reason: BlockReason | null;
  blocked_until: ISODateString | null;

  // --- Offline-first contract (ADR-0004) ---
  /** True when the row was created locally and synced to the server later. */
  created_offline: boolean;
  /** The terminal that created/updated the row, when offline. */
  terminal_id: UUID | null;
  /** Last time PowerSync successfully pushed this row upstream. */
  synced_at: ISODateString | null;
  /** Per-establishment Lamport sequence — used for LWW conflict resolution. */
  lamport_seq: number;

  created_at: ISODateString;
  updated_at: ISODateString;
}

/** Inline summary for the nested `category` resource on Room. */
export interface RoomCategorySummary {
  id: UUID;
  code: string;
  name: string;
  max_occupancy: number;
  base_price: string;
  bed_type: string;
  is_active: boolean;
}

/** Payload to `POST /api/v1/rooms`. Mirrors `CreateRoomAction` arguments. */
export interface CreateRoomInput {
  number: string;
  floor?: number | null;
  building?: string | null;
  wing?: string | null;
  area_sqm?: number | null;
  max_occupancy: number;
  bed_type: RoomBedType;
  room_category_id?: UUID | null;
  notes?: string | null;
  smoking_policy?: SmokingPolicy;
  view_type?: ViewType;
}

/** Payload to `PATCH /api/v1/rooms/{id}`. */
export type UpdateRoomInput = Partial<CreateRoomInput>;

/** Payload to `POST /api/v1/rooms/{id}/status`. */
export interface SetRoomStatusInput {
  status: RoomStatus;
  reason?: string | null;
  /** Last Lamport sequence seen locally — server rejects if its row is newer. */
  lamport_seq?: number | null;
}

/** Payload to `POST /api/v1/rooms/{id}/block`. */
export interface BlockRoomInput {
  block_reason: BlockReason;
  /** Required when `block_reason` is MAINTENANCE, RENOVATION, or OUT_OF_ORDER. */
  blocked_until?: ISODateString | null;
  reason?: string | null;
  lamport_seq?: number | null;
}

/** Payload to `POST /api/v1/rooms/{id}/assign`. */
export interface AssignRoomInput {
  reservation_id?: UUID | null;
  guest_name: string;
  guest_email?: string | null;
  check_in_date: string;
  check_out_date: string;
  notes?: string | null;
}

/** One row of the `GET /api/v1/rooms-rack` response. */
export interface RoomRackEntry {
  room_id: UUID;
  number: string;
  building: string | null;
  floor: number | null;
  status: RoomStatus;
  category_code: string | null;
  category_name: string | null;
  is_pmr_accessible: boolean;
  is_connecting: boolean;
  guest_name: string | null;
  check_in_date: string | null;
  check_out_date: string | null;
  reservation_id: UUID | null;
}

/** Envelope returned by `GET /api/v1/rooms-rack`. */
export interface RoomRackResponse {
  data: RoomRackEntry[];
}

/** One row of `GET /api/v1/rooms-cleaning-board`. */
export interface CleaningBoardEntry {
  room_id: UUID;
  number: string;
  floor: number | null;
  status: RoomStatus;
  last_housekeeping_at: ISODateString | null;
  housekeeping_minutes_required: number;
  blocked_reason: BlockReason | null;
}

/** Envelope returned by `GET /api/v1/rooms-cleaning-board`. */
export interface CleaningBoardResponse {
  data: CleaningBoardEntry[];
}

/** One row of `GET /api/v1/rooms-cartography`. */
export interface CartographyEntry {
  room_id: UUID;
  number: string;
  floor: number | null;
  building: string | null;
  wing: string | null;
  x: number | null;
  y: number | null;
  rotation: number | null;
  status: RoomStatus;
  is_pmr_accessible: boolean;
}

/** Envelope returned by `GET /api/v1/rooms-cartography`. */
export interface CartographyResponse {
  data: CartographyEntry[];
}

/** Query parameters for `GET /api/v1/rooms`. */
export interface ListRoomsParams {
  establishment_id?: UUID;
  status?: RoomStatus;
  room_category_id?: UUID;
  floor?: number;
  is_assignable?: boolean;
  search?: string;
}

/** One row in the immutable `room_status_history` table. */
export interface RoomStatusHistoryEntry {
  id: UUID;
  room_id: UUID;
  previous_status: RoomStatus | null;
  new_status: RoomStatus;
  changed_by_user_id: UUID | null;
  terminal_id: UUID | null;
  reason: string | null;
  changed_at: ISODateString;
}
