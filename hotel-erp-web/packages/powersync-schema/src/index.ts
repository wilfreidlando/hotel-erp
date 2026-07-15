import { createContext } from "react";
import { Schema, Table, type PowerSyncDatabase } from "@powersync/web";

/**
 * PowerSync schema — the single source of truth for the local SQLite
 * tables the web app reads/writes offline.
 *
 * The schema mirrors the source DB tables the PowerSync container
 * syncs (see `docker/powersync/config.yml`). Every column declared
 * here MUST have a matching column in the corresponding Postgres
 * source table (or the sync stream will silently drop it on insert).
 *
 * Column types use the PowerSync 1.x string union (`TEXT | INTEGER
 * | REAL`). Booleans are stored as `INTEGER` (0/1) — same convention
 * as the existing migrations on the server side.
 *
 * Indexed columns are flagged via `indexed: true` so the SDK
 * creates the SQLite index on first connect. The index list is the
 * minimum that the hot paths need (per-establishment filtering,
 * per-room history queries, ticket lookup by id).
 *
 * Sync buckets (per `docker/powersync/config.yml`):
 *   - operational_rooms → rooms, room_status_history
 *   - reference_room_categories → room_categories, room_category_equipment,
 *     room_category_photos, equipment
 *   - operational_maintenance → maintenance_tickets
 *   - reference_rates → rate_plans, rate_plan_room_categories, daily_rates
 *   - reference_establishment → establishments
 */
const rooms = new Table({
  name: "rooms",
  columns: [
    { name: "id", type: "TEXT", indexed: true },
    { name: "establishment_id", type: "TEXT", indexed: true },
    { name: "room_category_id", type: "TEXT" },
    { name: "number", type: "TEXT" },
    { name: "status", type: "TEXT" },
    { name: "floor", type: "INTEGER" },
    { name: "blocked_reason", type: "TEXT" },
    { name: "blocked_until", type: "TEXT" },
    { name: "notes", type: "TEXT" },
    { name: "lamport_seq", type: "INTEGER", indexed: true },
    { name: "max_occupancy", type: "INTEGER" },
    { name: "is_pmr_accessible", type: "INTEGER" },
    { name: "updated_at", type: "TEXT" },
  ],
});

const roomCategories = new Table({
  name: "room_categories",
  columns: [
    { name: "id", type: "TEXT", indexed: true },
    { name: "code", type: "TEXT" },
    { name: "name", type: "TEXT" },
    { name: "max_occupancy", type: "INTEGER" },
    { name: "base_price", type: "REAL" },
    { name: "bed_type", type: "TEXT" },
    { name: "is_active", type: "INTEGER" },
  ],
});

const maintenanceTickets = new Table({
  name: "maintenance_tickets",
  columns: [
    { name: "id", type: "TEXT", indexed: true },
    { name: "room_id", type: "TEXT", indexed: true },
    { name: "establishment_id", type: "TEXT", indexed: true },
    { name: "status", type: "TEXT" },
    { name: "priority", type: "TEXT" },
    { name: "title", type: "TEXT" },
    { name: "description", type: "TEXT" },
    { name: "opened_by_user_id", type: "TEXT" },
    { name: "opened_at", type: "TEXT" },
    { name: "resolved_at", type: "TEXT" },
    { name: "closed_at", type: "TEXT" },
  ],
});

const ratePlans = new Table({
  name: "rate_plans",
  columns: [
    { name: "id", type: "TEXT", indexed: true },
    { name: "establishment_id", type: "TEXT", indexed: true },
    { name: "code", type: "TEXT" },
    { name: "name", type: "TEXT" },
    { name: "is_active", type: "INTEGER" },
    { name: "valid_from", type: "TEXT" },
    { name: "valid_until", type: "TEXT" },
  ],
});

const establishments = new Table({
  name: "establishments",
  columns: [
    { name: "id", type: "TEXT", indexed: true },
    { name: "group_id", type: "TEXT", indexed: true },
    { name: "name", type: "TEXT" },
    { name: "country_code", type: "TEXT" },
    { name: "timezone", type: "TEXT" },
    { name: "currency", type: "TEXT" },
  ],
});

/**
 * Aggregate schema — version is bumped when a column is added or
 * removed. The PowerSync container detects a version mismatch and
 * triggers a resync (drops the local SQLite + re-pulls from the
 * server). Keep this rare; for additive columns the local table
 * can just grow.
 */
export const schema = new Schema({
  rooms,
  room_categories: roomCategories,
  maintenance_tickets: maintenanceTickets,
  rate_plans: ratePlans,
  establishments,
});

/**
 * React context for the live `PowerSyncDatabase` instance.
 *
 * The `PowerSyncProvider` (in `apps/app/app/providers/PowerSyncProvider.tsx`)
 * opens the database on mount and publishes the handle here. Pages
 * read it via `usePowerSync()` in `@hotel-erp/ui`.
 */
export const PowerSyncContext = createContext<PowerSyncDatabase | null>(null);
