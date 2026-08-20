/**
 * Module 2 — Rooms (CRUD + lifecycle + aggregates).
 *
 * Mirrors `hotel-erp-api/routes/api.php` lines 213-238.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  BlockReason,
  PaginatedResult,
  Room,
  RoomStatus,
  RoomStatusHistoryEntry,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListRoomsArgs {
  building?: string;
  floor?: number;
  wing?: string;
  status?: RoomStatus;
  bed_type?: string;
  room_category_id?: UUID;
  available?: boolean;
  search?: string;
  page?: number;
  per_page?: number;
}

export interface GetRackArgs {
  establishment_id: UUID;
  building?: string;
  floor?: number;
  date?: string;
}

export interface GetCleaningBoardArgs {
  establishment_id: UUID;
  building?: string;
  date?: string;
}

export interface GetCartographyArgs {
  establishment_id: UUID;
  building?: string;
  floor?: number;
}

export interface ChangeStatusArgs {
  status: RoomStatus;
  reason?: string;
  /** Lamport sequence — server rejects if its row is newer. */
  lamport_seq?: number | null;
}

export interface BlockArgs {
  block_reason: BlockReason;
  blocked_until?: string | null;
  reason?: string | null;
  lamport_seq?: number | null;
}

export interface AssignArgs {
  reservation_id?: UUID | null;
  guest_name: string;
  guest_email?: string | null;
  check_in_date: string;
  check_out_date: string;
  notes?: string | null;
}

export interface CreateRoomInput {
  number: string;
  floor?: number | null;
  building?: string | null;
  wing?: string | null;
  area_sqm?: number | null;
  max_occupancy: number;
  bed_type: string;
  room_category_id?: UUID | null;
  notes?: string | null;
  smoking_policy?: string;
  view_type?: string;
}

export interface UpdateRoomInput extends Partial<CreateRoomInput> {}

/** Input pour le surclassement (M3-9, M3-11) — changement de catégorie d'une chambre. */
export interface ChangeRoomCategoryArgs {
  room_id: UUID;
  new_category_id: UUID;
  reason?: string | null;
}

export class RoomsClient {
  public constructor(private readonly http: HttpClient) {}

  /** GET /rooms — paginated list. */
  public async listRooms(args?: ListRoomsArgs): Promise<PaginatedResult<Room>> {
    return this.http.fetchJson<PaginatedResult<Room>>("/establishment/rooms", {}, { params: args as Record<string, unknown> });
  }

  /** GET /rooms/{id} — single room with category loaded. */
  public async getRoom(id: UUID): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}`);
  }

  /** POST /rooms — create a room. */
  public async createRoom(input: CreateRoomInput): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>("/establishment/rooms", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  /** PATCH /rooms/{id} — update. */
  public async updateRoom(id: UUID, input: UpdateRoomInput): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  /** DELETE /rooms/{id} — soft delete. */
  public async deleteRoom(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/rooms/${id}`, { method: "DELETE" });
  }

  /** POST /rooms/{id}/status — change status (with Lamport check). */
  public async setStatus(id: UUID, args: ChangeStatusArgs): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}/status`, {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  /** POST /rooms/{id}/block — block a room with reason + optional end date. */
  public async block(id: UUID, args: BlockArgs): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}/block`, {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  /** POST /rooms/{id}/unblock — clear the block. */
  public async unblock(id: UUID, reason?: string | null): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}/unblock`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  /** POST /rooms/{id}/assign — pre-assign a room to a guest. */
  public async assign(id: UUID, args: AssignArgs): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}/assign`, {
      method: "POST",
      body: JSON.stringify(args),
    });
  }

  /** POST /rooms/{id}/housekeeping/done — mark room as cleaned. */
  public async markHousekeepingDone(id: UUID): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/establishment/rooms/${id}/housekeeping/done`, {
      method: "POST",
    });
  }

  /** GET /rooms/{id}/history — status change history. */
  public async getRoomHistory(id: UUID, limit?: number): Promise<ApiResponse<RoomStatusHistoryEntry[]>> {
    return this.http.fetchJson<ApiResponse<RoomStatusHistoryEntry[]>>(
      `/establishment/rooms/${id}/history`,
      {},
      { params: limit ? { limit } : undefined },
    );
  }

  /** GET /establishment/rooms/rack — board view (room × date grid). */
  public async rack(args: GetRackArgs): Promise<unknown> {
    return this.http.fetchJson<unknown>("/establishment/rooms/rack", {}, { params: args as unknown as Record<string, unknown> });
  }

  /** GET /establishment/rooms/cleaning-board — housekeeping board. */
  public async cleaningBoard(args: GetCleaningBoardArgs): Promise<unknown> {
    return this.http.fetchJson<unknown>("/establishment/rooms/cleaning-board", {}, { params: args as unknown as Record<string, unknown> });
  }

  /** GET /establishment/rooms/cartography — floor plan coordinates. */
  public async cartography(args: GetCartographyArgs): Promise<unknown> {
    return this.http.fetchJson<unknown>("/establishment/rooms/cartography", {}, { params: args as unknown as Record<string, unknown> });
  }

  /**
   * POST /establishment/room-categories/change-room — surclassement.
   *
   * Change la catégorie d'une chambre (Vol.1 §Module 3 — upgrade /
   * downgrade). Conserve l'historique des tarifs appliqués (M3-6) et
   * respecte la règle M3-11 : le prix convenu de la réservation
   * existante n'est PAS modifié par cette action.
   */
  public async changeRoomCategory(args: ChangeRoomCategoryArgs): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(
      "/establishment/room-categories/change-room",
      {
        method: "POST",
        body: JSON.stringify(args),
      },
    );
  }
}
