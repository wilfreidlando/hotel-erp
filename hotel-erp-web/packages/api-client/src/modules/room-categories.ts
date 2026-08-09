/**
 * Module 3 — Room categories (commercial categories + equipment + photos).
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/RoomCategoryController.php`
 * (see routes/api.php lines 196-214).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateRoomCategoryInput,
  PaginatedResult,
  Room,
  RoomCategory,
  UpdateRoomCategoryInput,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListRoomCategoriesArgs {
  status?: "active" | "inactive" | "draft";
  page?: number;
  per_page?: number;
}

export interface SyncEquipmentInput {
  equipment: Array<{ name: string; quantity: number }>;
}

export interface AddPhotoInput {
  url: string;
  caption?: string | null;
  order?: number;
}

export interface ChangeRoomCategoryArgs {
  room_id: UUID;
  to_category_id: UUID;
}

export class RoomCategoriesClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(
    args?: ListRoomCategoriesArgs,
  ): Promise<PaginatedResult<RoomCategory>> {
    return this.http.fetchJson<PaginatedResult<RoomCategory>>(
      `/establishment/room-categories`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async get(id: UUID): Promise<ApiResponse<RoomCategory>> {
    return this.http.fetchJson<ApiResponse<RoomCategory>>(
      `/establishment/room-categories/${id}`,
    );
  }

  public async create(
    input: CreateRoomCategoryInput,
  ): Promise<ApiResponse<RoomCategory>> {
    return this.http.fetchJson<ApiResponse<RoomCategory>>(`/establishment/room-categories`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async update(
    id: UUID,
    input: UpdateRoomCategoryInput,
  ): Promise<ApiResponse<RoomCategory>> {
    return this.http.fetchJson<ApiResponse<RoomCategory>>(
      `/establishment/room-categories/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async delete(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/room-categories/${id}`, {
      method: "DELETE",
    });
  }

  /** POST /room-categories/change-room — moves a room to a new category. */
  public async changeRoomCategory(
    args: ChangeRoomCategoryArgs,
  ): Promise<ApiResponse<Room>> {
    return this.http.fetchJson<ApiResponse<Room>>(
      `/establishment/room-categories/change-room`,
      { method: "POST", body: JSON.stringify(args) },
    );
  }

  /** GET /room-categories/{categoryId}/equipment */
  public async listEquipment(
    categoryId: UUID,
  ): Promise<ApiResponse<Array<{ id: UUID; name: string; quantity: number }>>> {
    return this.http.fetchJson(`/establishment/room-categories/${categoryId}/equipment`);
  }

  /** POST /room-categories/{categoryId}/equipment — replaces the full set. */
  public async syncEquipment(
    categoryId: UUID,
    payload: SyncEquipmentInput,
  ): Promise<ApiResponse<unknown>> {
    return this.http.fetchJson<ApiResponse<unknown>>(
      `/establishment/room-categories/${categoryId}/equipment`,
      { method: "POST", body: JSON.stringify(payload) },
    );
  }

  /** POST /room-categories/{categoryId}/photos — upload/add a photo. */
  public async addPhoto(
    categoryId: UUID,
    payload: AddPhotoInput,
  ): Promise<ApiResponse<unknown>> {
    return this.http.fetchJson<ApiResponse<unknown>>(
      `/establishment/room-categories/${categoryId}/photos`,
      { method: "POST", body: JSON.stringify(payload) },
    );
  }

  /** DELETE /room-categories/{categoryId}/photos/{photoId} */
  public async deletePhoto(
    categoryId: UUID,
    photoId: UUID,
  ): Promise<void> {
    await this.http.fetchJson<null>(
      `/establishment/room-categories/${categoryId}/photos/${photoId}`,
      { method: "DELETE" },
    );
  }

  /** PUT /room-categories/{categoryId}/photos/reorder */
  public async reorderPhotos(
    categoryId: UUID,
    orderedIds: UUID[],
  ): Promise<ApiResponse<unknown>> {
    return this.http.fetchJson<ApiResponse<unknown>>(
      `/establishment/room-categories/${categoryId}/photos/reorder`,
      { method: "PUT", body: JSON.stringify({ ordered_ids: orderedIds }) },
    );
  }

  /** GET /room-categories/{categoryId}/upgrade-rules */
  public async listUpgradeRules(categoryId: UUID): Promise<ApiResponse<unknown>> {
    return this.http.fetchJson<ApiResponse<unknown>>(
      `/establishment/room-categories/${categoryId}/upgrade-rules`,
    );
  }
}
