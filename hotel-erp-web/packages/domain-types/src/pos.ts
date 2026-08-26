/**
 * Module 19 — Restaurant / Bar (Point of Vente).
 *
 * Multivente-first design — every screen must support multiple sales
 * open in parallel without cross-pollination.
 */

import type { ISODateString, UUID } from "./common";
import type { FolioLineSource } from "./folio";
import type { PaymentMode } from "./billing";

// ---- Floor plan / tables ---------------------------------------------

export type TableStatus = "free" | "occupied" | "reserved" | "dirty";

export interface PosTable {
  id: UUID;
  establishment_id: UUID;
  /** Optional room-section ("Terrasse", "Salle", "Bar"). */
  section: string | null;
  number: string;
  seats: number;
  status: TableStatus;
  /** Position on the floor plan (percentages 0-100). */
  position_x: number | null;
  position_y: number | null;
  /** Current sale_id if occupied. */
  current_sale_id: UUID | null;
}

export interface CreatePosTableInput {
  establishment_id: UUID;
  section?: string | null;
  number: string;
  seats: number;
  position_x?: number | null;
  position_y?: number | null;
}

// ---- Sales (multivente) ----------------------------------------------

export type PosSaleStatus = "open" | "transferred_to_folio" | "cancelled" | "paid";

export type PosSaleChannel = "DIRECT" | "ROOM_CHARGE" | "WALK_IN";

export interface PosSale {
  id: UUID;
  establishment_id: UUID;
  /** Sequential human-readable number (e.g. "R-2026-000123"). */
  number: string;
  table_id: UUID | null;
  /** Optional link — when channel = ROOM_CHARGE, this is the receiver. */
  folio_id: UUID | null;
  reservation_id: UUID | null;
  guest_id: UUID | null;
  /**
   * Denormalised guest display name — populated when the sale is linked
   * to a folio or reservation. UI convenience field, server-derived.
   */
  guest_name: string | null;
  /** Number of covers (diners) — drives the auto-cover-count on receipt. */
  covers: number;
  channel: PosSaleChannel;
  status: PosSaleStatus;
  server_user_id: UUID;
  subtotal: string;
  /** Optional line discount applied to the whole sale. */
  discount_amount: string;
  /** Optional gratuity / service charge. */
  gratuity_amount: string;
  /** Optional tip collected at settle time. */
  tip_amount: string;
  tax_total: string;
  total: string;
  /** Sum of payments already applied. */
  paid_amount: string;
  /** Total - paid. Zero when fully settled. */
  balance: string;
  currency: string;
  opened_at: ISODateString;
  closed_at: ISODateString | null;
  /** Lines in chronological order. */
  lines: PosSaleLine[];
  /** Optional note (e.g. "allergies: nuts"). */
  notes: string | null;
}

export interface OpenPosSaleInput {
  establishment_id: UUID;
  table_id?: UUID | null;
  folio_id?: UUID | null;
  reservation_id?: UUID | null;
  guest_id?: UUID | null;
  /** Free-text guest name captured by the operator when no reservation is linked. */
  guest_name?: string | null;
  covers?: number;
  channel?: PosSaleChannel;
  notes?: string | null;
  /**
   * Client-generated id (UUIDv7) for a sale opened offline — the local
   * optimistic row and the server row must share it (chantier 5,
   * Lot 4). Omitted for an online open: the server mints its own.
   */
  id?: UUID;
  idempotency_key?: string;
}

// ---- Sale lines ----------------------------------------------------

export type PosLineStatus =
  | "draft"
  | "sent_to_kitchen"
  | "in_preparation"
  | "ready"
  | "served"
  | "voided";

export interface PosSaleLine {
  id: UUID;
  sale_id: UUID;
  /** Catalog item id (dish / drink). */
  item_id: UUID;
  item_name: string;
  item_sku: string | null;
  /** Optional KDS station routing (kitchen, bar, pastry…). */
  station: string | null;
  quantity: number;
  unit_price: string;
  /** quantity × unit_price. */
  amount: string;
  /** Line-level tax breakdown. */
  tax_rate: string;
  tax_amount: string;
  /** Modifiers — "sans gluten", "cuisson saignante", etc. */
  modifiers: string[];
  notes: string | null;
  status: PosLineStatus;
  sent_at: ISODateString | null;
  prepared_at: ISODateString | null;
  served_at: ISODateString | null;
  voided_at: ISODateString | null;
  voided_reason: string | null;
}

export interface AddPosLineInput {
  sale_id: UUID;
  item_id: UUID;
  quantity?: number;
  modifiers?: string[];
  notes?: string | null;
}

export interface UpdatePosLineInput {
  quantity?: number;
  modifiers?: string[];
  notes?: string | null;
}

// ---- Catalog (dishes/drinks) ----------------------------------------

export type PosItemKind = "DISH" | "DRINK" | "OTHER";

export interface PosItem {
  id: UUID;
  establishment_id: UUID;
  sku: string;
  name: string;
  description: string | null;
  kind: PosItemKind;
  /** KDS station where this item is prepared. */
  station: string;
  /** Default sale price (currency from establishment). */
  price: string;
  /** Tax rate applied to this item. */
  tax_rate: string;
  /** Allergens — array of codes (gf, dairy, nuts, etc.). */
  allergens: string[];
  is_active: boolean;
  available_from: string | null;
  available_until: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreatePosItemInput {
  establishment_id: UUID;
  sku: string;
  name: string;
  description?: string | null;
  kind: PosItemKind;
  station: string;
  price: string;
  tax_rate: string;
  allergens?: string[];
  is_active?: boolean;
  available_from?: string | null;
  available_until?: string | null;
}

// ---- Kitchen Display System (KDS) ----------------------------------
//
// Le wire-format (cf. `PosController::listKitchenTickets`) représente
// une carte par ligne de production, pas une vente agrégée : la cuisine
// prépare un article à la fois, avec ses modificateurs et sa note.
// L'ancien type déclarait `items[]` (agrégation par ticket) qui ne
// correspondait pas à la réponse réelle — c'est l'écart F5 (audit
// portail 2026-08-21).

export interface KitchenTicket {
  id: UUID;
  sale_id: UUID;
  sale_number: string;
  /** Source channel — POS direct / walk-in or ROOM_SERVICE mirror (PR #3.2). */
  sale_channel: string;
  /** Restaurant table number, or null for non-table tickets (room service, walk-in). */
  table_number: string | null;
  /** Room number for Room Service mirror lines — populated when the source
   *  line carried a `Chambre 204` prefix on its note. Null for POS tickets. */
  room_number: string | null;
  station: string;
  item_name: string;
  quantity: string;
  modifiers: string[];
  notes: string | null;
  status: PosLineStatus;
  sent_at: ISODateString | null;
  prepared_at: ISODateString | null;
  served_at: ISODateString | null;
  /** SLA — secondes depuis `sent_at`. */
  age_seconds: number;
}

// ---- Settle sale (checkout / charge to folio) ---------------------

export interface SettlePosSaleInput {
  sale_id: UUID;
  /** When channel = ROOM_CHARGE, just marks the sale settled + transfers to folio.
   *  When channel = DIRECT, requires payments[] (one or more). */
  payments: Array<{
    method: PaymentMode;
    amount: string;
    provider_reference?: string | null;
    /** Clé d'idempotence du paiement lui-même (chantier 5, Lot 4). */
    idempotency_key?: string;
  }>;
  /**
   * Clé d'idempotence du règlement lui-même — distincte de la clé par
   * paiement. Sans elle, un rejeu incrémenterait `paid_amount` une
   * seconde fois même si chaque paiement, lui, reste dédupliqué.
   */
  idempotency_key?: string;
}

// ---- List query types ----------------------------------------------

export interface ListPosTablesArgs {
  establishment_id?: UUID;
  section?: string;
  status?: TableStatus;
}
export interface ListPosSalesArgs {
  establishment_id?: UUID;
  status?: PosSaleStatus;
  table_id?: UUID;
  channel?: PosSaleChannel;
  page?: number;
  per_page?: number;
}
export interface ListPosItemsArgs {
  establishment_id?: UUID;
  kind?: PosItemKind;
  station?: string;
  is_active?: boolean;
  search?: string;
  page?: number;
  per_page?: number;
}

/** Re-export so consumers don't need a second import. */
export type { FolioLineSource };

/**
 * POS adjustment input — M19-12 / M6-C4 (Lot 5 PR #5.2).
 *
 * The backend applies `AdjustmentThresholdGuard` inside the same
 * transaction: a DISCOUNT > threshold or a COMP > amount_threshold
 * requires the actor to carry `approval_required_above` (typically
 * `pos_lead`). When the actor does not, the backend returns 422 with
 * `UnauthorizedManagerAdjustmentException`.
 */
export interface ApplyPosAdjustmentInput {
  sale_id: UUID;
  kind: "DISCOUNT" | "COMP" | "GRATUITY" | "TIP";
  amount: number;
  reason?: string;
  /** Server-side fallback when the request lacks `authorizing_user_id`. */
  requested_by_user_id: UUID;
}
