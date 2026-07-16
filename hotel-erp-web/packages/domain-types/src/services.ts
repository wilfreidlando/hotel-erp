/**
 * Modules 17 (Minibar), 18 (Blanchisserie), 20 (Room Service),
 * 21 (Spa), 22 (Salles de conférence), 23 (Événements).
 *
 * Each module feeds into the folio (Module 30 — billing). All share the
 * same pattern: a `ServiceOrder` aggregate that produces `FolioLine`s.
 */

import type { ISODateString, UUID } from "./common";

// ---- Common --------------------------------------------------------

export type ServiceOrderStatus =
  | "draft"
  | "submitted"
  | "accepted"
  | "in_progress"
  | "ready"
  | "delivered"
  | "cancelled";

export type ServiceOrderChannel = "STAFF" | "CLIENT_SELF_SERVICE";

export type ServiceOrderPriority = "NORMAL" | "EXPRESS" | "URGENT";

/** Where the order originated — used by the folio to attribute revenue. */
export type ServiceOrderSource = "ROOM_SERVICE" | "MINIBAR" | "LAUNDRY" | "SPA" | "CONFERENCE" | "EVENT" | "OTHER";

export interface ServiceOrderLine {
  id: UUID;
  order_id: UUID;
  /** Service-specific catalogue item id. */
  item_id: UUID;
  item_name: string;
  /** Per-unit price in the establishment's currency. */
  unit_price: string;
  quantity: number;
  amount: string;
  /** Free-text notes from the guest ("allergies", "cuisson", …). */
  notes: string | null;
}

export interface ServiceOrder {
  id: UUID;
  establishment_id: UUID;
  source: ServiceOrderSource;
  reference: string;
  /** Linked folio when charged — set after the order posts to billing. */
  folio_id: UUID | null;
  /** Guest context — denormalized from the reservation/folio. */
  reservation_id: UUID | null;
  guest_id: UUID | null;
  guest_name: string | null;
  room_id: UUID | null;
  room_number: string | null;
  status: ServiceOrderStatus;
  priority: ServiceOrderPriority;
  channel: ServiceOrderChannel;
  /** Total amount pre-tax (server-side authoritative). */
  subtotal: string;
  tax_amount: string;
  total: string;
  currency: string;
  notes: string | null;
  /** Delivery / fulfilment target — for room-service and laundry. */
  requested_for: ISODateString | null;
  delivered_at: ISODateString | null;
  /** Author of the order — staff member for staff channel, guest for self-service. */
  created_by_user_id: UUID | null;
  assigned_to_user_id: UUID | null;
  lines: ServiceOrderLine[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

// ---- Module 20 — Room Service ---------------------------------------

export interface RoomServiceItem {
  id: UUID;
  establishment_id: UUID;
  /** Section shown in the menu (e.g. "Breakfast", "Drinks", "Snacks"). */
  section: string;
  name: string;
  description: string | null;
  /** Optional photo URL. */
  image_url: string | null;
  price: string;
  tax_rate: string;
  /** Allergen codes — array (e.g. ["gf", "dairy", "nuts"]). */
  allergens: string[];
  /** Service hours — ISO times. */
  available_from: string | null;
  available_until: string | null;
  /** Estimated prep + delivery in minutes. */
  prep_minutes: number;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateRoomServiceOrderInput {
  establishment_id: UUID;
  reservation_id?: UUID | null;
  guest_id?: UUID | null;
  room_id?: UUID | null;
  lines: Array<{ item_id: UUID; quantity: number; notes?: string | null }>;
  requested_for?: ISODateString | null;
  notes?: string | null;
}

// ---- Module 17 — Minibar --------------------------------------------

export type MinibarLineSource = "MINIBAR_CONSUMPTION" | "MINIBAR_REPLENISHMENT";

export interface MinibarInventoryItem {
  id: UUID;
  establishment_id: UUID;
  room_category_id: UUID;
  /** Reference list of products expected in this category's minibar. */
  sku: string;
  product_name: string;
  unit_price: string;
  /** Quantity expected in the room after housekeeping reset. */
  expected_quantity: number;
  /** Optional image for the housekeeping interface. */
  image_url: string | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface MinibarConsumption {
  id: UUID;
  establishment_id: UUID;
  /** Room inspected + reservation context. */
  reservation_id: UUID | null;
  room_id: UUID;
  folio_id: UUID | null;
  /** Items declared missing vs the inventory reference list. */
  consumptions: Array<{
    inventory_item_id: UUID;
    product_name: string;
    quantity: number;
    unit_price: string;
    amount: string;
  }>;
  /** Author — the housekeeper. */
  declared_by_user_id: UUID;
  declared_at: ISODateString;
  /** Posted to folio automatically once declared. */
  posted_to_folio_at: ISODateString | null;
}

export interface CreateMinibarConsumptionInput {
  establishment_id: UUID;
  reservation_id?: UUID | null;
  room_id: UUID;
  consumptions: Array<{ inventory_item_id: UUID; quantity: number }>;
}

// ---- Module 18 — Laundry --------------------------------------------

export type LaundryServiceKind = "STANDARD" | "EXPRESS" | "DRY_CLEANING" | "IRONING";
export type LaundryOrderStatus = ServiceOrderStatus;
export type LaundryProvider = "INTERNAL" | "EXTERNAL";

export interface LaundryOrderLine extends ServiceOrderLine {
  /** Per-garment service kind — drives price + turnaround. */
  kind: LaundryServiceKind;
  /** Optional color / special instructions. */
  color: string | null;
  notes: string | null;
}

export interface LaundryOrder extends Omit<ServiceOrder, "lines"> {
  source: "LAUNDRY";
  provider: LaundryProvider;
  /** Requested pickup time. */
  pickup_at: ISODateString | null;
  /** Promised return time. */
  return_by: ISODateString | null;
  lines: LaundryOrderLine[];
}

export interface CreateLaundryOrderInput {
  establishment_id: UUID;
  reservation_id?: UUID | null;
  guest_id?: UUID | null;
  room_id?: UUID | null;
  provider?: LaundryProvider;
  pickup_at?: ISODateString | null;
  return_by?: ISODateString | null;
  lines: Array<{ item_id: UUID; kind: LaundryServiceKind; quantity: number; color?: string | null; notes?: string | null }>;
  notes?: string | null;
}

// ---- Module 21 — Spa, Piscine, Salle de sport -----------------------

export type SpaResourceKind = "MASSAGE_ROOM" | "FACIAL_ROOM" | "POOL" | "GYM" | "YOGA_STUDIO";

export interface SpaResource {
  id: UUID;
  establishment_id: UUID;
  name: string;
  kind: SpaResourceKind;
  capacity: number;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type SpaPractitionerRole = "MASSEUR" | "ESTHETICIEN" | "COACH" | "MAITRE_NAGEUR";

export interface SpaPractitioner {
  id: UUID;
  establishment_id: UUID;
  name: string;
  role: SpaPractitionerRole;
  /** ISO times — daily availability windows (same for every day). */
  available_from: string | null;
  available_until: string | null;
  /** Day-of-week off (0=Sun, 6=Sat). */
  off_days: number[];
  is_active: boolean;
}

export interface SpaService {
  id: UUID;
  establishment_id: UUID;
  name: string;
  description: string | null;
  /** Duration in minutes — drives availability calculations. */
  duration_minutes: number;
  /** Required resource kind (room / pool / etc.). */
  resource_kind: SpaResourceKind;
  /** Required practitioner role. */
  required_role: SpaPractitionerRole;
  price: string;
  tax_rate: string;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface SpaBooking {
  id: UUID;
  establishment_id: UUID;
  service_id: UUID;
  practitioner_id: UUID;
  resource_id: UUID | null;
  reservation_id: UUID | null;
  guest_id: UUID;
  guest_name: string;
  /** ISO datetime of the booking slot. */
  scheduled_at: ISODateString;
  scheduled_end_at: ISODateString;
  status: "scheduled" | "confirmed" | "in_progress" | "completed" | "cancelled" | "no_show";
  /** Auto-posted to folio on completion. */
  folio_id: UUID | null;
  total: string;
  currency: string;
  notes: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateSpaBookingInput {
  establishment_id: UUID;
  service_id: UUID;
  practitioner_id: UUID;
  resource_id?: UUID | null;
  reservation_id?: UUID | null;
  guest_id: UUID;
  scheduled_at: ISODateString;
  notes?: string | null;
}

// ---- Module 22 — Conference rooms ---------------------------------

export interface ConferenceRoom {
  id: UUID;
  establishment_id: UUID;
  name: string;
  /** Layout — th��tre / U / banquet / classroom. */
  layout: string;
  capacity: number;
  surface_sqm: number | null;
  /** Equipment catalogue (projector, screen, sound, etc.). */
  equipment: string[];
  /** Hourly rate (in establishment currency). */
  hourly_rate: string;
  /** Day rate when booked full-day. */
  daily_rate: string | null;
  is_active: boolean;
}

export interface ConferenceBooking {
  id: UUID;
  establishment_id: UUID;
  room_id: UUID;
  /** Reservation or event reference. */
  reservation_id: UUID | null;
  event_id: UUID | null;
  company_id: UUID | null;
  company_name: string;
  /** Status flow: provisional → confirmed → in_progress → completed. */
  status: "provisional" | "confirmed" | "in_progress" | "completed" | "cancelled";
  starts_at: ISODateString;
  ends_at: ISODateString;
  /** Expected attendees (for setup planning). */
  expected_attendees: number;
  /** Layout chosen for this booking — may override room default. */
  layout: string | null;
  /** Mises en place (coffee, lunch, etc.) attached to the event. */
  catering_package_ids: UUID[];
  /** Auto-posted to the company's city-ledger account on completion. */
  folio_id: UUID | null;
  /** Computed total (hourly * hours + catering). */
  total: string;
  currency: string;
  notes: string | null;
}

export interface CreateConferenceBookingInput {
  establishment_id: UUID;
  room_id: UUID;
  reservation_id?: UUID | null;
  event_id?: UUID | null;
  company_id?: UUID | null;
  starts_at: ISODateString;
  ends_at: ISODateString;
  expected_attendees: number;
  layout?: string | null;
  notes?: string | null;
}

// ---- Module 23 — Events -------------------------------------------

export type EventKind = "WEDDING" | "SEMINAR" | "BANQUET" | "RECEPTION" | "CONFERENCE";

export interface Event {
  id: UUID;
  establishment_id: UUID;
  name: string;
  kind: EventKind;
  starts_at: ISODateString;
  ends_at: ISODateString;
  /** Linked conference room(s). */
  conference_room_ids: UUID[];
  /** Linked company (for B2B invoicing). */
  company_id: UUID | null;
  /** Resources mobilised (room, kitchen, staff). */
  resource_ids: UUID[];
  /** Master event contact — usually the event manager. */
  contact_user_id: UUID | null;
  status: "draft" | "confirmed" | "in_progress" | "completed" | "cancelled";
  notes: string | null;
  /** Total budgeted cost (read-only — for reporting). */
  total: string;
  currency: string;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreateEventInput {
  establishment_id: UUID;
  name: string;
  kind: EventKind;
  starts_at: ISODateString;
  ends_at: ISODateString;
  conference_room_ids?: UUID[];
  company_id?: UUID | null;
  notes?: string | null;
}

// ---- List query types ----------------------------------------------

export interface ListRoomServiceOrdersArgs {
  establishment_id?: UUID;
  status?: ServiceOrderStatus;
  reservation_id?: UUID;
  page?: number;
  per_page?: number;
}
export interface ListMinibarConsumptionsArgs {
  establishment_id?: UUID;
  room_id?: UUID;
  from?: ISODateString;
  to?: ISODateString;
  page?: number;
  per_page?: number;
}
export interface ListLaundryOrdersArgs {
  establishment_id?: UUID;
  status?: ServiceOrderStatus;
  page?: number;
  per_page?: number;
}
export interface ListSpaBookingsArgs {
  establishment_id?: UUID;
  status?: SpaBooking["status"];
  practitioner_id?: UUID;
  date?: ISODateString;
  page?: number;
  per_page?: number;
}
export interface ListConferenceBookingsArgs {
  establishment_id?: UUID;
  room_id?: UUID;
  status?: ConferenceBooking["status"];
  from?: ISODateString;
  to?: ISODateString;
  page?: number;
  per_page?: number;
}
export interface ListEventsArgs {
  establishment_id?: UUID;
  status?: Event["status"];
  kind?: EventKind;
  page?: number;
  per_page?: number;
}
