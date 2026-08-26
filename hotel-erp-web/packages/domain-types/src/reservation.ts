/**
 * Module 9 — Reservation domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Reservation*` and the
 * `App\Domain\Reservation\Models\Reservation` model.
 */

import type { ISODateString, UUID } from "./common";

export interface ListReservationsArgs {
  establishment_id?: UUID;
  guest_id?: UUID;
  status?: ReservationStatus | ReservationStatus[];
  source?: ReservationSource;
  check_in_from?: ISODateString;
  check_in_to?: ISODateString;
  reference?: string;
  include_cancelled?: boolean;
  search?: string;
  page?: number;
  per_page?: number;
}

/**
 * Chantier 22 — `PENDING_REALLOCATION` ajouté (M1-14, D-057) : 9e
 * statut, émis quand l'établissement est mis en pause et qu'une
 * réservation doit être arbitrée par un opérateur. Mirroir de
 * `App\Domain\Reservation\Models\ReservationStatus` (PHP), source de
 * vérité des transitions.
 */
export type ReservationStatus =
  | "DRAFT"
  | "PENDING"
  | "CONFIRMED"
  | "GUARANTEED"
  | "CHECKED_IN"
  | "CHECKED_OUT"
  | "CANCELLED"
  | "NO_SHOW"
  | "PENDING_REALLOCATION";

/**
 * Chantier 22 — corrigé : `RESERVATION_STATUS_LABEL` et
 * `RESERVATION_STATUS_VARIANT` étaient déclarés ici en doublon du
 * registre canonique (`@/presentation/status/status-registry`), avec
 * un jeu de statuts qui a fini par diverger (absence de
 * `PENDING_REALLOCATION`). Le seul consommateur
 * (`reservation-list-page.tsx`) a été migré vers le registre
 * canonique — voir M9-É14. `RESERVATION_STATUS_COLOR` reste ici : il
 * n'est actuellement consommé nulle part, mais n'est pas un doublon
 * du registre (le registre ne porte pas de couleur hex, seulement un
 * `Variant` du design-system) — conservé tel quel, hors périmètre de
 * cette correction.
 */
export const RESERVATION_STATUS_COLOR: Record<ReservationStatus, string> = {
  DRAFT: "#9CA3AF",
  PENDING: "#F59E0B",
  CONFIRMED: "#2563EB",
  GUARANTEED: "#059669",
  CHECKED_IN: "#16A34A",
  CHECKED_OUT: "#1F2937",
  CANCELLED: "#DC2626",
  NO_SHOW: "#BE123C",
  PENDING_REALLOCATION: "#7C3AED",
};

export type ReservationSource =
  | "DIRECT"
  | "PHONE"
  | "EMAIL"
  | "BOOKING_ENGINE"
  | "CHANNEL_MANAGER"
  | "OTA"
  | "WALK_IN"
  | "CORPORATE"
  | "TRAVEL_AGENT";

/**
 * Chantier 21 — corrigé : typé `CARD | DEPOSIT | TRAVEL_AGENT | CORPORATE | NONE`
 * jusqu'ici, un jeu de valeurs qui ne correspond pas à
 * `TakeGuaranteeAction::ALLOWED_TYPES` côté serveur (`NONE`, `CARD`,
 * `DEPOSIT`, `AGENCY`) — envoyer `TRAVEL_AGENT` ou `CORPORATE` aurait
 * levé `InvalidArgumentException: Unknown guarantee type`. Sans
 * appelant réel jusqu'à ce chantier, l'écart n'avait jamais été
 * exercé. M9-12 exige trois alternatives distinctes à l'empreinte
 * bancaire (dépôt en espèces, pré-paiement, caution) que le serveur
 * ne distingue pas non plus — un seul type `DEPOSIT` les couvre
 * toutes : point ouvert, voir M9 zones ouvertes, non résolu ici par
 * un enum inventé.
 */
export type GuaranteeType = "CARD" | "DEPOSIT" | "AGENCY" | "NONE";

export interface Reservation {
  id: UUID;
  reference: string;
  establishment_id: UUID;
  guest_id: UUID;
  /** Inline guest summary when loaded. */
  guest?: { id: UUID; first_name: string; last_name: string; email: string | null; vip: boolean } | null;
  /** Chantier 14 (M12-4) — partenaire B2B rattaché, s'il en existe un. */
  partner_id?: UUID | null;
  room_id: UUID | null;
  room_category_id: UUID | null;
  check_in_date: ISODateString;
  check_out_date: ISODateString;
  nights: number;
  adults: number;
  children: number;
  status: ReservationStatus;
  source: ReservationSource;
  total_amount: string;
  currency: string;
  /** ISO-8601 datetime when the guest actually arrived. */
  checked_in_at: ISODateString | null;
  checked_out_at: ISODateString | null;
  cancelled_at: ISODateString | null;
  /** Free-text cancellation reason. */
  cancellation_reason: string | null;
  /** Free-text internal notes (not visible to guests). */
  internal_notes: string | null;
  /** Back-compat alias — older UIs refer to {@link internal_notes} as `notes`. */
  notes?: string | null;
  /**
   * Chantier 21 — corrigé : typé non-nullable jusqu'ici alors que
   * `ReservationResource` renvoie `null` tant qu'aucune garantie n'a
   * été prise (`Reservation::$guarantee_type` est `string|null` côté
   * modèle serveur, jamais normalisé à `"NONE"`). Sans écran
   * consommant ce champ avant ce chantier, l'écart n'avait jamais été
   * exercé.
   */
  guarantee_type: GuaranteeType | null;
  /** Jamais renseigné par `TakeGuaranteeAction` à ce jour (absent de `ReservationResource`) — voir M9 zones ouvertes. */
  guarantee_amount: string | null;
  guarantee_reference: string | null;
  /** Absent du type jusqu'à ce chantier alors que `ReservationResource` le renvoie déjà. */
  guarantee_taken_at: ISODateString | null;
  /** True when the booking was created offline (PowerSync). */
  created_offline: boolean;
  /** Lamport sequence (offline-first conflict resolution). */
  lamport_seq: number;
  synced_at: ISODateString | null;
  terminal_id: UUID | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface ReservationLine {
  id: UUID;
  reservation_id: UUID;
  room_id: UUID | null;
  rate_plan_id: UUID | null;
  description: string;
  date: ISODateString;
  quantity: number;
  unit_price: string;
  amount: string;
  tax_rate: string;
  tax_amount: string;
  /** When true, this line represents a discount (negative amount). */
  is_discount: boolean;
  created_at: ISODateString;
}

export interface AvailabilityQuery {
  establishment_id: UUID;
  check_in_date: ISODateString;
  check_out_date: ISODateString;
  adults: number;
  children?: number;
  room_category_id?: UUID;
}

export interface AvailabilityResponse {
  available: boolean;
  rooms_available: number;
  /** Cheapest available rate, in the establishment's currency. */
  cheapest_rate: string | null;
  currency: string;
}

export interface ReservationQuoteRequest {
  establishment_id: UUID;
  room_category_id: UUID;
  check_in_date: ISODateString;
  check_out_date: ISODateString;
  adults: number;
  children?: number;
  rate_plan_id?: UUID;
  promo_code?: string;
}

export interface ReservationQuote {
  currency: string;
  nights: number;
  subtotal: string;
  taxes: string;
  total: string;
  /** Per-day breakdown. */
  lines: Array<{
    date: ISODateString;
    rate_plan_name: string;
    unit_price: string;
    amount: string;
  }>;
}

/**
 * Chantier 5, Lot 7 — corrigé pour correspondre au contrat réel du
 * backend (`CreateReservationRequest::rules()`). La forme précédente
 * (`establishment_id`, `guest: {first_name,...}`, `room_id`,
 * `internal_notes`) ne correspondait à aucun champ lu côté serveur —
 * `establishment_id` n'est jamais accepté (déduit du `TenancyContext`)
 * et le reste n'a jamais eu de correspondant. Sans appelant réel
 * (`useCreateReservation` n'était invoqué nulle part), l'écart n'avait
 * jamais été détecté.
 */
export interface CreateReservationInput {
  reference: string;
  source?: ReservationSource;
  channel?: string | null;
  guest_id?: UUID;
  /** Chantier 14 (M12-4) — impose le tarif du contrat actif du partenaire, s'il en existe un. */
  partner_id?: UUID | null;
  guest_full_name: string;
  guest_email?: string | null;
  guest_phone?: string | null;
  guest_locale?: string;
  guest_country_code?: string | null;
  check_in_date: ISODateString;
  check_out_date: ISODateString;
  adults?: number;
  children?: number;
  infants?: number;
  room_category_id?: UUID;
  rate_plan_id?: UUID;
  currency?: string;
  special_requests?: string | null;
  metadata?: Record<string, unknown>;
  /** Écriture hors-ligne — id UUIDv7 généré côté terminal. */
  id?: UUID;
  idempotency_key?: string;
  created_offline?: boolean;
  terminal_id?: string;
  lamport_seq?: number;
  /**
   * M9-26/M9-27 — dérogation managériale tracée, requise pour créer
   * une réservation pour un client en liste noire de l'établissement
   * (`CreateReservationRequest::rules()` côté serveur). Sans ce champ,
   * ou avec une valeur vide, le serveur refuse la création avec
   * `422 BLACKLISTED_GUEST`. Fournir ce champ exige le rôle
   * `head_receptionist` ou `director` sur l'établissement courant,
   * sinon le serveur refuse avec `403`
   * (`CreateReservationRequest::authorize()`).
   */
  blacklist_waiver_reason?: string | null;
}

export interface UpdateReservationInput extends Partial<CreateReservationInput> {}

/**
 * ADR-0063 — une chambre demandée au sein d'une réservation de
 * groupe. Miroir de `GroupRoomRequest` (PHP).
 */
export interface GroupRoomRequest {
  room_category_id?: UUID | null;
  rate_plan_id?: UUID | null;
  check_in_date: ISODateString;
  check_out_date: ISODateString;
  adults: number;
  children?: number;
  child_ages?: number[] | null;
  /** Occupant de cette chambre — replie sur l'organisateur du groupe si non fourni. */
  guest_full_name?: string | null;
  guest_id?: UUID | null;
  guest_email?: string | null;
  guest_phone?: string | null;
}

/**
 * ADR-0063 — réservation de groupe : une mère + une fille par chambre
 * demandée. Miroir de `CreateGroupReservationInput` (PHP).
 */
export interface CreateGroupReservationInput {
  reference: string;
  organizer_name: string;
  /** Fiche client déjà connue de l'organisateur, si applicable. */
  organizer_guest_id?: UUID | null;
  organizer_email?: string | null;
  organizer_phone?: string | null;
  organizer_locale?: string;
  organizer_country_code?: string | null;
  source?: ReservationSource;
  channel?: string | null;
  currency?: string;
  partner_id?: UUID | null;
  rooms: GroupRoomRequest[];
  /**
   * Requis uniquement si la `GroupBookingPolicy` active exige un
   * dépôt (`deposit_required_percent`) et que le groupe atteint son
   * seuil (`min_rooms_for_group_rate`) — sinon ignoré. Sans ces deux
   * champs alors qu'un dépôt est requis, le serveur refuse la
   * création entière (422 `GROUP_DEPOSIT_REQUIRED`), avec le montant
   * attendu dans le message.
   */
  deposit_amount?: string | null;
  /** Même énumération que `RecordFolioPaymentRequest` (M30). */
  deposit_method?: "CASH" | "CARD" | "BANK_TRANSFER" | "CHECK" | "VOUCHER" | "ONLINE_GATEWAY" | null;
}

export interface CancelReservationInput {
  reason: string;
  /** True if the no-show/cancellation fee must still be charged. */
  charge_fee?: boolean;
  /** Free-text internal note for the audit trail. */
  internal_note?: string | null;
}

export interface ReservationAuditEvent {
  id: UUID;
  reservation_id: UUID;
  actor_id: UUID | null;
  actor_name: string | null;
  action: string;
  details: Record<string, unknown> | null;
  occurred_at: ISODateString;
}

export interface ListReservationAuditArgs {
  reservation_id: UUID;
  page?: number;
  per_page?: number;
}
