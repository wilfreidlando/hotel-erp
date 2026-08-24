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
import type { ApiResponse, PaginatedResult } from "@hotel-erp/domain-types";

/**
 * Bug réel corrigé (Chantier 27) : ce type portait aussi un champ
 * `blacklists: GuestBlacklistDTO[]` que `GuestResource.php` (backend)
 * n'a jamais renvoyé — seuls les champs dérivés ci-dessous existent
 * réellement dans la réponse. Le seul consommateur (`guests/[id]/page.tsx`)
 * plantait donc à chaque ouverture (`.blacklists.find(...)` sur
 * `undefined`), jamais détecté faute d'un lien menant vers cette page
 * avant que la liste des clients n'existe.
 */
export interface GuestDTO {
  id: string;
  establishment_id: string;
  first_name: string;
  last_name: string;
  full_name: string;
  email: string | null;
  phone: string | null;
  nationality: string | null;
  vip_status: "SILVER" | "GOLD" | "PLATINUM" | null;
  is_vip: boolean;
  is_blacklisted: boolean;
  blacklist_reason: string | null;
  blacklist_since: string | null;
}

export interface ListGuestsArgs {
  search?: string;
  blacklisted?: boolean;
  vip?: boolean;
  page?: number;
  per_page?: number;
}

/**
 * Contrat réel de `POST establishment/guests`
 * (`CreateGuestRequest.php`) — distinct du DTO de lecture `GuestDTO`
 * (ex. `vip_status` s'y règle directement, `is_vip`/`is_blacklisted`
 * sont dérivés côté serveur, jamais envoyés).
 */
export interface CreateGuestPayload {
  first_name: string;
  last_name: string;
  email?: string | null;
  phone?: string | null;
  /** ISO 3166-1 alpha-3 (ex. "CMR") — pas alpha-2. */
  nationality?: string | null;
  /** ISO 639-1 (ex. "fr"). */
  language?: string | null;
  birth_date?: string | null;
  vip_status?: "SILVER" | "GOLD" | "PLATINUM" | null;
  marketing_consent?: boolean;
  data_processing_consent?: boolean;
}

export class GuestClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(args?: ListGuestsArgs): Promise<PaginatedResult<GuestDTO>> {
    return this.http.fetchJson<PaginatedResult<GuestDTO>>(
      "/establishment/guests",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async create(payload: CreateGuestPayload): Promise<ApiResponse<GuestDTO>> {
    return this.http.fetchJson<ApiResponse<GuestDTO>>("/establishment/guests", {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }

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
