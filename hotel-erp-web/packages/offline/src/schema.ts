import { column, Schema, Table } from "@powersync/web";

/**
 * PowerSync schema for the offline-first app.
 *
 * Uses PowerSync 1.39+ API (column.text / column.integer / column.real).
 * Source of truth — every column declared here MUST match the
 * corresponding Postgres source table.
 *
 * Sprint F1-T1 — extended with reservations, folios, folio_lines,
 * guests, housekeeping_tasks, pos_sales, pos_lines so the terminal can
 * operate offline-first (ADR-0004, Vol.1 §Phase 1).
 */

const rooms = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    room_category_id: column.text,
    number: column.text,
    status: column.text,
    floor: column.integer,
    blocked_reason: column.text,
    blocked_until: column.text,
    notes: column.text,
    lamport_seq: column.integer,
    max_occupancy: column.integer,
    is_pmr_accessible: column.integer,
    updated_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_lamport: ["lamport_seq"],
    },
  },
);

const roomCategories = new Table(
  {
    id: column.text,
    code: column.text,
    name: column.text,
    max_occupancy: column.integer,
    base_price: column.real,
    bed_type: column.text,
    is_active: column.integer,
  },
  { indexes: { pk: ["id"] } },
);

const maintenanceTickets = new Table(
  {
    id: column.text,
    room_id: column.text,
    establishment_id: column.text,
    status: column.text,
    priority: column.text,
    title: column.text,
    description: column.text,
    opened_by_user_id: column.text,
    opened_at: column.text,
    resolved_at: column.text,
    closed_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_room: ["room_id"],
      by_establishment: ["establishment_id"],
    },
  },
);

const ratePlans = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    code: column.text,
    name: column.text,
    is_active: column.integer,
    valid_from: column.text,
    valid_until: column.text,
  },
  { indexes: { pk: ["id"], by_establishment: ["establishment_id"] } },
);

const establishments = new Table(
  {
    id: column.text,
    group_id: column.text,
    name: column.text,
    country_code: column.text,
    timezone: column.text,
    currency: column.text,
  },
  { indexes: { pk: ["id"], by_group: ["group_id"] } },
);

// F1-T1 — reservations
const reservations = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    reference: column.text,
    guest_full_name: column.text,
    guest_email: column.text,
    guest_phone: column.text,
    status: column.text,
    channel: column.text,
    check_in_date: column.text,
    check_out_date: column.text,
    nights: column.integer,
    adults: column.integer,
    children: column.integer,
    infants: column.integer,
    total_amount: column.real,
    currency: column.text,
    notes: column.text,
    lamport_seq: column.integer,
    created_offline: column.integer,
    terminal_id: column.text,
    synced_at: column.text,
    updated_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_status: ["establishment_id", "status"],
      by_date: ["establishment_id", "check_in_date"],
      by_reference: ["establishment_id", "reference"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — guests (light snapshot for offline)
const guests = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    first_name: column.text,
    last_name: column.text,
    email: column.text,
    phone: column.text,
    vip: column.integer,
    blacklisted: column.integer,
    loyalty_tier: column.text,
    loyalty_points: column.integer,
    updated_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
    },
  },
);

// F1-T1 — folios (one per reservation, append-only)
const folios = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    reservation_id: column.text,
    guest_id: column.text,
    status: column.text, // OPEN / CLOSED / SUSPENDED / CANCELLED
    currency: column.text,
    balance_cents: column.integer,
    opened_at: column.text,
    closed_at: column.text,
    opened_by_user_id: column.text,
    closed_by_user_id: column.text,
    lamport_seq: column.integer,
    created_offline: column.integer,
    terminal_id: column.text,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_reservation: ["reservation_id"],
      by_status: ["establishment_id", "status"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — folio_lines (charges, immutable)
const folioLines = new Table(
  {
    id: column.text,
    folio_id: column.text,
    establishment_id: column.text,
    kind: column.text,
    source: column.text,
    description: column.text,
    quantity: column.real,
    unit_price_cents: column.integer,
    total_cents: column.integer,
    tax_id: column.text,
    tax_rate: column.real,
    occurred_at: column.text,
    posted_by_user_id: column.text,
    source_reference: column.text,
    reservation_line_id: column.text,
    pos_sale_line_id: column.text,
    lamport_seq: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_folio: ["folio_id"],
      by_establishment: ["establishment_id"],
      by_occurred_at: ["folio_id", "occurred_at"],
    },
  },
);

// F1-T1 — housekeeping_tasks
const housekeepingTasks = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    room_id: column.text,
    assigned_user_id: column.text,
    status: column.text, // PENDING / IN_PROGRESS / COMPLETED / SKIPPED
    task_type: column.text,
    notes: column.text,
    priority: column.integer,
    started_at: column.text,
    completed_at: column.text,
    created_at: column.text,
    lamport_seq: column.integer,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_room: ["room_id"],
      by_status: ["establishment_id", "status"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — pos_sales (terminal POS)
const posSales = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    terminal_id: column.text,
    number: column.text,
    table_id: column.text,
    folio_id: column.text,
    reservation_id: column.text,
    guest_id: column.text,
    guest_name: column.text,
    channel: column.text,
    status: column.text, // OPEN / PAID / TRANSFERRED_TO_FOLIO / CANCELLED
    server_user_id: column.text,
    covers: column.integer,
    subtotal_cents: column.integer,
    tax_total_cents: column.integer,
    total_cents: column.integer,
    paid_cents: column.integer,
    balance_cents: column.integer,
    tip_cents: column.integer,
    currency: column.text,
    opened_at: column.text,
    closed_at: column.text,
    lamport_seq: column.integer,
    created_offline: column.integer,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_terminal: ["terminal_id"],
      by_status: ["terminal_id", "status"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — pos_lines
const posLines = new Table(
  {
    id: column.text,
    sale_id: column.text,
    establishment_id: column.text,
    item_id: column.text,
    sku: column.text,
    name: column.text,
    station: column.text,
    quantity: column.real,
    unit_price_cents: column.integer,
    total_cents: column.integer,
    tax_rate: column.real,
    tax_id: column.text,
    modifiers: column.text, // JSON-encoded
    notes: column.text,
    kitchen_status: column.text, // draft / sent_to_kitchen / in_preparation / ready / served / voided
    sent_to_kitchen_at: column.text,
    served_at: column.text,
    lamport_seq: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_sale: ["sale_id"],
      by_kitchen: ["establishment_id", "kitchen_status"],
    },
  },
);

// F1-T1 — pending_mutations queue (for offline write replay)
const pendingMutations = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    terminal_id: column.text,
    endpoint: column.text,
    method: column.text,
    payload: column.text, // JSON-encoded
    idempotency_key: column.text,
    created_at: column.text,
    attempts: column.integer,
    last_error: column.text,
    status: column.text, // pending / syncing / synced / failed
  },
  {
    indexes: {
      pk: ["id"],
      by_status: ["status", "created_at"],
      by_terminal: ["terminal_id", "status"],
    },
  },
);

export const offlineSchema = new Schema({
  rooms,
  room_categories: roomCategories,
  maintenance_tickets: maintenanceTickets,
  rate_plans: ratePlans,
  establishments,
  reservations,
  guests,
  folios,
  folio_lines: folioLines,
  housekeeping_tasks: housekeepingTasks,
  pos_sales: posSales,
  pos_lines: posLines,
  pending_mutations: pendingMutations,
});