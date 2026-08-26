/**
 * Module 9 — Reservations client.
 *
 * The reservations client is the **operational pivot** of the PMS. It
 * orchestrates the dependencies on:
 *
 *   - **Configuration** (M6) — for cancellation / guarantee / no-show
 *     / deposit / modification / children policies.
 *   - **Tarification** (M8) — for the pricing engine: rate plans,
 *     daily rates, taxes, LOS discounts, seasonal pricing.
 *   - **Guest** (M24) — for guest lookup / dedupe (Vol.1 §Module 24).
 *   - **Folio** (X1) — created automatically at check-in.
 *   - **Check-in** (M14) — opens the folio when the guest arrives.
 *
 * The client itself is a thin transport. The pricing logic lives on
 * the server (`POST /api/v1/reservations/quote` returns the full
 * breakdown). The client never tries to compute prices locally — that
 * would create a second source of truth.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AvailabilityQuery,
  AvailabilityResponse,
  CancelReservationInput,
  CheckInReservationInput,
  CreateGroupReservationInput,
  CreateReservationInput,
  Guest,
  GuestMatch,
  ListReservationAuditArgs,
  ListReservationsArgs,
  PaginatedResult,
  Reservation,
  ReservationQuote,
  ReservationQuoteRequest,
  UpdateReservationInput,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Chantier 21 — forme réelle renvoyée par
 * `GuestController::search()` / `GuestResource::toArray()`
 * (`hotel-erp-api/app/Http/Resources/GuestResource.php`). Volontairement
 * distincte du type `Guest` du domaine (M24 — profil CDP complet), qui
 * ne correspond pas non plus à ce que la ressource renvoie
 * aujourd'hui (`full_name` vs `first_name`/`last_name`, `is_vip` vs
 * `vip`, `blacklist_status` vs `is_blacklisted`, etc.) — écart plus
 * large, propre à M24, non traité ici.
 */
export interface GuestSearchResult {
  id: UUID;
  external_id: string | null;
  first_name: string | null;
  last_name: string;
  full_name: string;
  email: string | null;
  phone: string | null;
  nationality: string | null;
  language: string | null;
  birth_date: string | null;
  vip_status: string | null;
  is_vip: boolean;
  blacklist_status: string | null;
  is_blacklisted: boolean;
  blacklist_reason: string | null;
  blacklist_since: string | null;
}

export class ReservationsClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Quote (Pricing engine — M8 + M6) --------------------------------
  /**
   * Server-side pricing engine. Combines rate plans, daily rates,
   * seasonal periods, LOS discounts, taxes, and cancellation policy
   * snapshot into a `Quote`. Always call this before creating a
   * reservation to display the price to the guest.
   */
  public async quote(input: ReservationQuoteRequest): Promise<ApiResponse<ReservationQuote>> {
    return this.http.fetchJson<ApiResponse<ReservationQuote>>(`/establishment/reservations/quote`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Availability ----------------------------------------------------
  /**
   * Best-available-rate lookup — what room categories are sellable
   * for the requested dates and how many units remain.
   */
  public async availability(query: AvailabilityQuery): Promise<ApiResponse<AvailabilityResponse>> {
    const qs = `?${new URLSearchParams(query as unknown as Record<string, string>)}`;
    return this.http.fetchJson<ApiResponse<AvailabilityResponse>>(`/establishment/reservations/availability${qs}`, {
      method: "GET",
    });
  }

  // ---- CRUD ------------------------------------------------------------
  public async list(args?: ListReservationsArgs): Promise<PaginatedResult<Reservation>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Reservation>>(`/establishment/reservations${qs}`);
  }

  public async get(id: string): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}`);
  }

  public async getByReference(reference: string): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(
      `/establishment/reservations/by-reference/${encodeURIComponent(reference)}`,
    );
  }

  public async create(input: CreateReservationInput): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  /**
   * ADR-0063 — réservation de groupe : une mère + une fille par
   * chambre demandée. Retourne la mère, avec ses filles chargées.
   */
  public async createGroup(
    input: CreateGroupReservationInput,
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/group`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async update(
    id: string,
    input: UpdateReservationInput,
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async cancel(
    id: string,
    input: CancelReservationInput,
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}/cancel`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Workflow transitions -------------------------------------------
  /**
   * Confirm a pending reservation. Triggers the guarantee check
   * (M6 `GuaranteePolicy`). Emits `ReservationConfirmed`.
   */
  public async confirm(id: string): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}/confirm`, {
      method: "POST",
    });
  }

  /**
   * Take a guarantee (M9-11/M9-12). Sets `guarantee_type` +
   * `guarantee_reference` on the reservation; moves a CONFIRMED
   * reservation to GUARANTEED (see `TakeGuaranteeAction`).
   *
   * Chantier 21 — corrigé : le contrat déclaré ici (`amount` +
   * `provider_reference`) ne correspond pas au contrat canonique lu
   * côté serveur (`ReservationController::takeGuarantee()` —
   * `guarantee_type` requis, parmi `CARD | DEPOSIT | AGENCY | NONE`,
   * + `guarantee_reference` optionnelle). `amount` n'est lu nulle
   * part côté serveur ; l'ancien contrat ne pouvait produire, via son
   * repli de compatibilité, qu'une garantie `DEPOSIT` — jamais
   * `CARD` ni `AGENCY`. Sans appelant réel jusqu'ici, l'écart n'avait
   * jamais été exercé.
   */
  public async takeGuarantee(
    id: string,
    input: { guarantee_type: "CARD" | "DEPOSIT" | "AGENCY" | "NONE"; guarantee_reference?: string | null },
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}/guarantee`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  /**
   * Mark no-show (Vol.1 §Module 9 no-show handling).
   * Releases the room back to inventory and applies the no-show policy
   * (M6 `NoShowPolicy`) — typically a one-night charge.
   */
  public async markNoShow(
    id: string,
    input: { reason?: string } = {},
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}/no-show`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  /**
   * Extend the stay after check-in (CDC §Module 14 — prolongation).
   * Re-runs the pricing engine for the new nights and updates the folio.
   */
  public async extend(
    id: string,
    input: { new_check_out_date: string; reason?: string },
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}/extend`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  /**
   * Transfer the guest to another room (Vol.1 §Module 14 — rehousing).
   * Used when a maintenance issue, complaint, or overbooking requires
   * a room change mid-stay.
   */
  public async transfer(
    id: string,
    input: { to_room_id: string; reason: string },
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(`/establishment/reservations/${id}/transfer`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Check-in / check-out (Sprint B1 — HOTFIX-CHECKLIST#c1) ----

  /**
   * Open the folio + assign the room + transition the reservation
   * to CHECKED_IN. Idempotent: re-calling on a CHECKED_IN reservation
   * is a no-op (returns the current state).
   */
  public async checkIn(
    id: string,
    input: { room_id: string; idempotency_key?: string },
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(
      `/establishment/reservations/${id}/check-in`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  /**
   * Close the folio (balance must be 0) + mark the room VACANT_DIRTY
   * + transition the reservation to CHECKED_OUT.
   *
   * The caller is expected to post any outstanding payments to the
   * folio BEFORE calling this endpoint — otherwise the backend throws
   * FolioNotBalancedException and the action rolls back.
   */
  public async checkOut(
    id: string,
    input: {
      idempotency_key?: string;
      late_checkout_hours?: number;
      /** ADR-0063 / M12-12 — dérogation à la limite de crédit d'un compte débiteur. */
      credit_limit_override_reason?: string;
    } = {},
  ): Promise<ApiResponse<Reservation>> {
    return this.http.fetchJson<ApiResponse<Reservation>>(
      `/establishment/reservations/${id}/check-out`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ---- Guests (M24) ----------------------------------------------------
  /**
   * Search for an existing guest by email / phone / name. Used by the
   * reservation form to dedupe before creating a new guest (Vol.1
   * §Module 24 — "Détection et fusion de doublons").
   *
   * Chantier 21 — le type de retour déclaré était `GuestMatch[]`
   * (`{ guest, score, matched_on }`), un contrat qui n'a jamais existé
   * côté serveur : sans appelant réel jusqu'ici, l'écart n'avait pas
   * été détecté (même schéma que `CreateReservationInput` avant le
   * chantier 5, Lot 7). `GuestController::search()` renvoie
   * `GuestResource::collection()` — un tableau plat, sans score ni
   * fusion de doublons (non implémentée). Corrigé pour refléter le
   * contrat réel ({@link GuestSearchResult}) plutôt que de forcer un
   * type aspirationnel sur une réponse qui ne le porte pas. Le type
   * `Guest` du domaine (M24 complet — profil CDP) ne correspond pas
   * non plus aux champs réellement renvoyés par `GuestResource`
   * (`full_name`, `is_vip`, `blacklist_status`, …) — écart plus large,
   * propre à M24, signalé mais non traité ici (hors périmètre de ce
   * chantier).
   */
  public async searchGuests(query: {
    email?: string;
    phone?: string;
    last_name?: string;
    establishment_id?: UUID;
  }): Promise<ApiResponse<GuestSearchResult[]>> {
    const qs = `?${new URLSearchParams(query as Record<string, string>)}`;
    return this.http.fetchJson<ApiResponse<GuestSearchResult[]>>(`/establishment/guests/search${qs}`);
  }

  public async getGuest(id: UUID): Promise<ApiResponse<Guest>> {
    return this.http.fetchJson<ApiResponse<Guest>>(`/establishment/guests/${id}`);
  }

  // ---- Audit -----------------------------------------------------------
  /**
   * Reservation-level audit trail. Includes all domain events that
   * touched the reservation (Created, Confirmed, Cancelled, Guaranteed,
   * Transferred, CheckedIn, CheckedOut, …).
   */
  public async getAudit(
    args: ListReservationAuditArgs,
  ): Promise<ApiResponse<Array<Record<string, unknown>>>> {
    const qs = `?${new URLSearchParams(
      Object.fromEntries(Object.entries(args).filter(([, v]) => v != null)) as Record<string, string>,
    )}`;
    return this.http.fetchJson<ApiResponse<Array<Record<string, unknown>>>>(
      `/establishment/reservations/${args.reservation_id}/audit${qs}`,
    );
  }

  // ---- Offline sync (PowerSync) ---------------------------------------
  /**
   * Bulk upsert reservations from an offline terminal. The server
   * applies LWW via `lamport_seq` and re-validates availability — if
   * the room has been sold to another guest in the meantime, the
   * reservation is rejected with a `RESERVATION_CONFLICT` error and
   * the client must propose an alternative (rehousing).
   */
  public async syncReservations(payload: {
    reservations: unknown[];
    terminal_id?: string | null;
  }): Promise<unknown> {
    return this.http.fetchJson(`/establishment/sync/reservations`, {
      method: "POST",
      body: JSON.stringify(payload),
    });
  }
}

// Re-export input types so consumers don't need a second import path.
export type {
  AvailabilityQuery,
  AvailabilityResponse,
  CancelReservationInput,
  CheckInReservationInput,
  CreateGroupReservationInput,
  CreateReservationInput,
  Guest,
  GuestMatch,
  ListReservationAuditArgs,
  ListReservationsArgs,
  Reservation,
  ReservationQuote,
  ReservationQuoteRequest,
  UpdateReservationInput,
};
