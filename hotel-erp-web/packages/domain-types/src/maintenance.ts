/**
 * Module 16 — Maintenance ticket domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Maintenance/`.
 */

import type { ISODateString, UUID } from "./common";
import type { RoomStatus } from "./room";

export type MaintenanceTicketStatus =
  | "OPEN"
  | "IN_PROGRESS"
  | "RESOLVED"
  | "CLOSED"
  | "CANCELLED";

export type MaintenancePriority = "LOW" | "NORMAL" | "HIGH" | "URGENT";

export interface MaintenanceTicket {
  id: UUID;
  room_id: UUID;
  establishment_id: UUID;
  status: MaintenanceTicketStatus;
  priority: MaintenancePriority;
  category: string | null;
  title: string;
  description: string;
  opened_by_user_id: UUID;
  assigned_to_user_id: UUID | null;
  closed_by_user_id: UUID | null;
  opened_at: ISODateString;
  resolved_at: ISODateString | null;
  closed_at: ISODateString | null;
  resolution_note: string | null;
}

export interface MaintenanceTicketWithRoom extends MaintenanceTicket {
  room_number: string;
  room_status: RoomStatus;
}

export interface OpenMaintenanceTicketInput {
  room_id: UUID;
  priority?: MaintenancePriority;
  category?: string | null;
  title: string;
  description: string;
  assigned_to_user_id?: UUID | null;
}

export interface CloseMaintenanceTicketInput {
  resolution_note?: string | null;
}
