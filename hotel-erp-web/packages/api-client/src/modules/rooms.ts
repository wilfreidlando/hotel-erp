/**
 * Module 2/3 — Rooms and Room Categories.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AssignRoomInput,
  BlockRoomInput,
  CartographyResponse,
  CleaningBoardResponse,
  CreateRoomCategoryInput,
  CreateRoomInput,
  PaginatedResult,
  Room,
  RoomCategory,
  RoomRackResponse,
  RoomStatus,
  UpdateRoomCategoryInput,
  UpdateRoomInput,
} from "@hotel-erp/domain-types";

export interface ListRoomsArgs {
  establishment_id?: string;
  status?: RoomStatus;
  room_category_id?: string;
  floor?: number;
  is_assignable?: boolean;
  search?: string;
  page?: number;
  per_page?: number;
}

export interface GetRackArgs {
  establishment_id: string;
  date?: string;
  floor?: number;
}

export class RoomsClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Rooms -------------------------------------------------------------
  public async listRooms(args?: ListRoomsArgs): Promise<PaginatedResult<Room>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Room>>(`/rooms${qs}`);
  }
  public async getRoom(id: string): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}`);
  }
  public async createRoom(input: CreateRoomInput): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateRoom(id: string, input: UpdateRoomInput): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteRoom(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/rooms/${id}`, { method: "DELETE" });
  }

  // ---- Lifecycle transitions --------------------------------------------
  public async setStatus(
    id: string,
    status: RoomStatus,
    reason?: string,
    lamport_seq?: number | null,
  ): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}/status`, {
      method: "POST",
      body: JSON.stringify({ status, reason, lamport_seq }),
    });
  }
  public async block(id: string, input: BlockRoomInput): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}/block`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async unblock(id: string, reason?: string | null): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}/unblock`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async assign(id: string, input: AssignRoomInput): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}/assign`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async markHousekeepingDone(id: string): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(`/rooms/${id}/housekeeping/done`, {
      method: "POST",
    });
  }

  // ---- Aggregates (Vol.1 §Module 2 — Plan / Cartographie / Cleaning board)
  public async rack(args: GetRackArgs): Promise<RoomRackResponse> {
    const qs = `?${new URLSearchParams(
      Object.fromEntries(
        Object.entries(args).map(([k, v]) => [k, v == null ? "" : String(v)]),
      ) as Record<string, string>,
    )}`;
    return this.http.fetchJson<RoomRackResponse>(`/rooms-rack${qs}`);
  }
  public async cleaningBoard(args: { establishment_id: string; date?: string }): Promise<CleaningBoardResponse> {
    const qs = `?${new URLSearchParams(
      Object.fromEntries(
        Object.entries(args).map(([k, v]) => [k, v == null ? "" : String(v)]),
      ) as Record<string, string>,
    )}`;
    return this.http.fetchJson<CleaningBoardResponse>(`/rooms-cleaning-board${qs}`);
  }
  public async cartography(args: {
    establishment_id: string;
    floor?: number;
  }): Promise<CartographyResponse> {
    const qs = `?${new URLSearchParams(
      Object.fromEntries(
        Object.entries(args).map(([k, v]) => [k, v == null ? "" : String(v)]),
      ) as Record<string, string>,
    )}`;
    return this.http.fetchJson<CartographyResponse>(`/rooms-cartography${qs}`);
  }

  // ---- History -----------------------------------------------------------
  public async getRoomHistory(id: string, limit?: number): Promise<ApiResponse<unknown[]>> {
    const qs = limit ? `?limit=${limit}` : "";
    return this.http.fetchJson<ApiResponse<unknown[]>>(`/rooms/${id}/history${qs}`);
  }

  // ---- Offline sync ------------------------------------------------------
  public async syncRooms(payload: { rooms: unknown[]; terminal_id?: string | null }): Promise<unknown> {
    return this.http.fetchJson(`/sync/rooms`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }

  // ---- Room categories --------------------------------------------------
  public async listCategories(params: { establishment_id: string }): Promise<PaginatedResult<RoomCategory>> {
    const qs = `?${new URLSearchParams(params as Record<string, string>)}`;
    return this.http.fetchJson<PaginatedResult<RoomCategory>>(`/room-categories${qs}`);
  }
  public async getCategory(id: string): Promise<ApiResponse<RoomCategory>> {
    return this.http.fetchJson<ApiResponse<RoomCategory>>(`/room-categories/${id}`);
  }
  public async createCategory(input: CreateRoomCategoryInput): Promise<ApiResponse<RoomCategory>> {
    return this.http.fetchJson<ApiResponse<RoomCategory>>(`/room-categories`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateCategory(
    id: string,
    input: UpdateRoomCategoryInput,
  ): Promise<ApiResponse<RoomCategory>> {
    return this.http.fetchJson<ApiResponse<RoomCategory>>(`/room-categories/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteCategory(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/room-categories/${id}`, {
      method: "DELETE",
    });
  }
}
