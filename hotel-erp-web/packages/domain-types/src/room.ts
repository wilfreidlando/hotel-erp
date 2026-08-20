/**
 * Module 2 — Room Management domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Room/` and the enums in
 * `hotel-erp-api/app/Domain/Room/Models/`.
 *
 * Convention : les valeurs sont en **snake_case** pour correspondre
 * au format JSON produit par `RoomResource` (`$this->status->value`
 * sur l'enum PHP). Chantier 17 — M2-É3 ajoute `cleaning_in_progress`.
 *
 * L'ancien type `RoomStatusLegacy` (snake_case) devient la source de
 * vérité ; l'ancien `RoomStatus` (SCREAMING_SNAKE_CASE — un drift
 * historique) reste exporté comme `RoomStatusPhpEnum` pour les
 * consommateurs qui se réfèrent au **nom de cas** de l'enum PHP
 * plutôt qu'à sa valeur.
 */

import type { ISODateString, UUID } from "./common";

/**
 * Statuts d'une chambre, tels que véhiculés par l'API (`status`
 * dans la réponse JSON). La source de vérité est l'enum PHP
 * `App\Domain\Room\Models\RoomStatus` ; toute valeur ajoutée ici
 * doit exister dans cet enum.
 */
export type RoomStatus =
  | "vacant_clean"
  | "vacant_dirty"
  | "cleaning_in_progress"
  | "occupied_clean"
  | "occupied_dirty"
  | "inspected"
  | "blocked"
  | "out_of_service"
  | "out_of_order";

/**
 * Noms de cas de l'enum PHP — pour les consommateurs qui se réfèrent
 * au nom SCREAMING_SNAKE_CASE plutôt qu'à la valeur snake_case
 * (ex : libellés de rôles, sélecteurs dans le code UI).
 */
export type RoomStatusPhpEnum =
  | "VACANT_CLEAN"
  | "VACANT_DIRTY"
  | "CLEANING_IN_PROGRESS"
  | "OCCUPIED_CLEAN"
  | "OCCUPIED_DIRTY"
  | "VACANT_INSPECTED"
  | "BLOCKED"
  | "OUT_OF_SERVICE"
  | "OUT_OF_ORDER";

/** Mapping PHP enum case ↔ valeur API. */
export const ROOM_STATUS_PHP_TO_VALUE: Record<RoomStatusPhpEnum, RoomStatus> = {
  VACANT_CLEAN: "vacant_clean",
  VACANT_DIRTY: "vacant_dirty",
  CLEANING_IN_PROGRESS: "cleaning_in_progress",
  OCCUPIED_CLEAN: "occupied_clean",
  OCCUPIED_DIRTY: "occupied_dirty",
  VACANT_INSPECTED: "inspected",
  BLOCKED: "blocked",
  OUT_OF_SERVICE: "out_of_service",
  OUT_OF_ORDER: "out_of_order",
};

/** Tints used by the room rack grid (Tailwind-friendly hex). */
export const ROOM_STATUS_TINTS: Record<RoomStatus, string> = {
  vacant_clean: "bg-green-50 text-green-800 border-green-200",
  vacant_dirty: "bg-amber-50 text-amber-900 border-amber-200",
  cleaning_in_progress: "bg-sky-50 text-sky-900 border-sky-200",
  occupied_clean: "bg-blue-50 text-blue-900 border-blue-200",
  occupied_dirty: "bg-rose-50 text-rose-900 border-rose-200",
  inspected: "bg-teal-50 text-teal-800 border-teal-200",
  blocked: "bg-purple-50 text-purple-900 border-purple-200",
  out_of_service: "bg-gray-100 text-gray-700 border-gray-300",
  out_of_order: "bg-gray-200 text-gray-800 border-gray-400",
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