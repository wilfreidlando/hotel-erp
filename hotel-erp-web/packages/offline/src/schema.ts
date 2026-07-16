import { column, Schema, Table } from "@powersync/web";

/**
 * PowerSync schema for the offline-first app.
 *
 * Uses PowerSync 1.39+ API (column.text / column.integer / column.real).
 * Source of truth — every column declared here MUST match the
 * corresponding Postgres source table.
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

export const offlineSchema = new Schema({
  rooms,
  room_categories: roomCategories,
  maintenance_tickets: maintenanceTickets,
  rate_plans: ratePlans,
  establishments,
});
