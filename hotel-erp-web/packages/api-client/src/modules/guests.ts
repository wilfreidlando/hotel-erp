/**
 * Module 24 — Guest client.
 *
 * Mirrors `app/Http/Controllers/Api/V1/Guest/GuestController.php`.
 * Chantier 24 — jusqu'ici, seul `guest-preferences-loyalty.ts` (le
 * sous-module préférences/fidélité) était câblé côté front : aucun
 * module ne consommait `show`/`blacklist`/`lift-blacklist`, rendant
 * ces actions backend inatteignables depuis l'écran fiche client.
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export interface GuestBlacklistDTO {
  id: string;
  guest_id: string;
  establishment_id: string;
  reason: string;
  created_by: string;
  created_at: string;
  lifted_at: string | null;
  lifted_by_user_id: string | null;
  lift_reason: string | null;
}

export interface GuestDTO {
  id: string;
  establishment_id: string;
  first_name: string;
  last_name: string;
  email: string | null;
  phone: string | null;
  nationality: string | null;
  vip_status: "SILVER" | "GOLD" | "PLATINUM" | null;
  blacklists: GuestBlacklistDTO[];
}

export class GuestClient {
  public constructor(private readonly http: HttpClient) {}

  public async show(guestId: string): Promise<ApiResponse<GuestDTO>> {
    return this.http.fetchJson<ApiResponse<GuestDTO>>(`/establishment/guests/${guestId}`);
  }

  public async blacklist(guestId: string, reason: string): Promise<ApiResponse<GuestDTO>> {
    return this.http.fetchJson<ApiResponse<GuestDTO>>(
      `/establishment/guests/${guestId}/blacklist`,
      { method: "POST", body: JSON.stringify({ reason }) },
    );
  }

  public async liftBlacklist(guestId: string, reason: string): Promise<ApiResponse<GuestDTO>> {
    return this.http.fetchJson<ApiResponse<GuestDTO>>(
      `/establishment/guests/${guestId}/lift-blacklist`,
      { method: "POST", body: JSON.stringify({ reason }) },
    );
  }
}
