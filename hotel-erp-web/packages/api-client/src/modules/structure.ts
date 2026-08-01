/**
 * Module 1 — Buildings / Wings / Floors client (Sprint C3).
 *
 * Mirrors `app/Domain/Establishment/Models/{Building,Wing,Floor}.php`
 * on the backend. Used by the establishments/[id]/buildings page
 * (Sprint C3.3) and the rooms/cartography view (replaces the flat
 * RoomController::cartography endpoint).
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export interface BuildingDTO {
  id: string;
  establishment_id: string;
  code: string;
  name: string;
  floors_above_ground: number;
  floors_below_ground: number;
  total_floors: number;
  build_year: number | null;
  notes: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface WingDTO {
  id: string;
  establishment_id: string;
  building_id: string;
  code: string;
  name: string;
  notes: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface FloorDTO {
  id: string;
  establishment_id: string;
  building_id: string;
  wing_id: string | null;
  level: number;
  name: string | null;
  label: string;
  notes: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface CartographyNode {
  building: { id: string; code: string; name: string } | null;
  wings: Array<{
    wing: { id: string; code: string; name: string } | null;
    floors: Array<{
      floor: { id: string; level: number | null; name: string } | null;
      rooms: unknown[];
    }>;
  }>;
}

export class StructureClient {
  public constructor(private readonly http: HttpClient) {}

  // ─── Buildings ───────────────────────────────────────────────────

  public async listBuildings(establishmentId: string): Promise<ApiResponse<BuildingDTO[]>> {
    return this.http.fetchJson<ApiResponse<BuildingDTO[]>>(
      `/establishments/${establishmentId}/structure/buildings`,
    );
  }

  public async createBuilding(
    establishmentId: string,
    input: {
      code: string;
      name: string;
      floors_above_ground?: number;
      floors_below_ground?: number;
      build_year?: number | null;
      notes?: string | null;
    },
  ): Promise<ApiResponse<BuildingDTO>> {
    return this.http.fetchJson<ApiResponse<BuildingDTO>>(
      `/establishments/${establishmentId}/structure/buildings`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateBuilding(
    establishmentId: string,
    id: string,
    input: Partial<{
      code: string;
      name: string;
      floors_above_ground: number;
      floors_below_ground: number;
      build_year: number | null;
      notes: string | null;
    }>,
  ): Promise<ApiResponse<BuildingDTO>> {
    return this.http.fetchJson<ApiResponse<BuildingDTO>>(
      `/establishments/${establishmentId}/structure/buildings/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteBuilding(establishmentId: string, id: string): Promise<{ data: { deleted: boolean } }> {
    return this.http.fetchJson<{ data: { deleted: boolean } }>(
      `/establishments/${establishmentId}/structure/buildings/${id}`,
      { method: "DELETE" },
    );
  }

  // ─── Wings ────────────────────────────────────────────────────────

  public async listWings(
    establishmentId: string,
    buildingId: string,
  ): Promise<ApiResponse<WingDTO[]>> {
    return this.http.fetchJson<ApiResponse<WingDTO[]>>(
      `/establishments/${establishmentId}/structure/buildings/${buildingId}/wings`,
    );
  }

  public async createWing(
    establishmentId: string,
    buildingId: string,
    input: { code: string; name: string; notes?: string | null },
  ): Promise<ApiResponse<WingDTO>> {
    return this.http.fetchJson<ApiResponse<WingDTO>>(
      `/establishments/${establishmentId}/structure/buildings/${buildingId}/wings`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ─── Floors ──────────────────────────────────────────────────────

  public async listFloors(
    establishmentId: string,
    buildingId: string,
  ): Promise<ApiResponse<FloorDTO[]>> {
    return this.http.fetchJson<ApiResponse<FloorDTO[]>>(
      `/establishments/${establishmentId}/structure/buildings/${buildingId}/floors`,
    );
  }

  public async createFloor(
    establishmentId: string,
    buildingId: string,
    input: { level: number; wing_id?: string | null; name?: string | null; notes?: string | null },
  ): Promise<ApiResponse<FloorDTO>> {
    return this.http.fetchJson<ApiResponse<FloorDTO>>(
      `/establishments/${establishmentId}/structure/buildings/${buildingId}/floors`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ─── Cartography ────────────────────────────────────────────────

  public async cartography(establishmentId: string): Promise<ApiResponse<CartographyNode[]>> {
    return this.http.fetchJson<ApiResponse<CartographyNode[]>>(
      `/establishments/${establishmentId}/structure/cartography`,
    );
  }
}