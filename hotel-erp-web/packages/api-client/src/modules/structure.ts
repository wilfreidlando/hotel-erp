/**
 * Module 1 — Buildings / Wings / Floors client (Sprint C3).
 *
 * Mirrors `app/Domain/Establishment/Models/{Building,Wing,Floor}.php`
 * on the backend. Used by the establishments/[id]/buildings page
 * (Sprint C3.3) and the rooms/cartography view (replaces the flat
 * RoomController::cartography endpoint).
 *
 * Chantier 30 (25 août 2026) — les URLs pointaient vers
 * `/establishments/{id}/structure/...`, un chemin qui n'a jamais
 * existé côté serveur (les routes réelles vivent sous
 * `establishment/structure/*`, résolues via l'établissement courant
 * de la session — voir `routes/api.establishment.php`). Aucune
 * méthode de ce client n'a donc jamais pu créer un bâtiment, une aile
 * ou un étage. `establishmentId` reste inutile en paramètre d'URL ;
 * l'appelant continue de fixer l'établissement courant via
 * `client.setEstablishment(establishmentId)` avant chaque appel,
 * comme pour tout le reste du client établissement.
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

  public async listBuildings(): Promise<ApiResponse<BuildingDTO[]>> {
    return this.http.fetchJson<ApiResponse<BuildingDTO[]>>(
      `/establishment/structure/buildings`,
    );
  }

  public async createBuilding(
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
      `/establishment/structure/buildings`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateBuilding(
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
      `/establishment/structure/buildings/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteBuilding(id: string): Promise<{ data: { deleted: boolean } }> {
    return this.http.fetchJson<{ data: { deleted: boolean } }>(
      `/establishment/structure/buildings/${id}`,
      { method: "DELETE" },
    );
  }

  // ─── Wings ────────────────────────────────────────────────────────

  public async listWings(buildingId: string): Promise<ApiResponse<WingDTO[]>> {
    return this.http.fetchJson<ApiResponse<WingDTO[]>>(
      `/establishment/structure/buildings/${buildingId}/wings`,
    );
  }

  public async createWing(
    buildingId: string,
    input: { code: string; name: string; notes?: string | null },
  ): Promise<ApiResponse<WingDTO>> {
    return this.http.fetchJson<ApiResponse<WingDTO>>(
      `/establishment/structure/buildings/${buildingId}/wings`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ─── Floors ──────────────────────────────────────────────────────

  public async listFloors(buildingId: string): Promise<ApiResponse<FloorDTO[]>> {
    return this.http.fetchJson<ApiResponse<FloorDTO[]>>(
      `/establishment/structure/buildings/${buildingId}/floors`,
    );
  }

  public async createFloor(
    buildingId: string,
    input: { level: number; wing_id?: string | null; name?: string | null; notes?: string | null },
  ): Promise<ApiResponse<FloorDTO>> {
    return this.http.fetchJson<ApiResponse<FloorDTO>>(
      `/establishment/structure/buildings/${buildingId}/floors`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ─── Cartography ────────────────────────────────────────────────
  //
  // Non déplacée : `establishment/rooms/cartography` (RoomController)
  // reste l'implémentation active, celle-ci n'a jamais été branchée
  // côté routes — écart distinct, signalé, non traité ici.

  public async cartography(establishmentId: string): Promise<ApiResponse<CartographyNode[]>> {
    return this.http.fetchJson<ApiResponse<CartographyNode[]>>(
      `/establishments/${establishmentId}/structure/cartography`,
    );
  }
}
