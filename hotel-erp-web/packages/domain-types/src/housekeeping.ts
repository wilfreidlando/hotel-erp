/**
 * Module 15 — Housekeeping domain types.
 *
 * Mirrors `hotel-erp-api/app/Domain/Housekeeping/Models/HousekeepingTask.php`
 * and the `HousekeepingTaskStatus` / `HousekeepingTaskType` enums.
 */

import type { ISODateString, UUID } from "./common";

export type HousekeepingTaskStatus =
  | "PENDING"
  | "IN_PROGRESS"
  | "COMPLETED"
  | "INSPECTED"
  | "CANCELLED";

export type HousekeepingTaskType =
  | "STANDARD_CLEAN"
  | "TURNOVER_CLEAN"
  | "DEEP_CLEAN"
  | "INSPECTION"
  | "TOUCH_UP";

export type HousekeepingTaskPriority = "LOW" | "NORMAL" | "HIGH" | "URGENT";

export interface HousekeepingTask {
  id: UUID;
  room_id: UUID;
  /** Numéro de chambre (M2 — wire enrichi côté API) pour l'affichage. */
  room_number?: string | null;
  establishment_id: UUID;
  assigned_to_user_id: UUID | null;
  /** Nom complet de l'agent assigné (enrichi côté API). */
  assigned_to_user_name?: string | null;
  assigned_by_user_id: UUID | null;
  status: HousekeepingTaskStatus;
  status_label: string;
  type: HousekeepingTaskType;
  type_label: string;
  priority: HousekeepingTaskPriority;
  /** ISO date (YYYY-MM-DD). */
  scheduled_date: string | null;
  /** HH:MM (24-hour). */
  scheduled_window_start: string | null;
  /** HH:MM (24-hour). */
  scheduled_window_end: string | null;
  started_at: ISODateString | null;
  completed_at: ISODateString | null;
  inspected_at: ISODateString | null;
  inspected_by_user_id: UUID | null;
  actual_minutes: number | null;
  notes: string | null;
  inspection_notes: string | null;
  /**
   * Number of times the task has been re-opened by a rejected
   * inspection. KPI for the housekeeping team (chronic problems
   * surface on rooms with high `rework_count`).
   */
  rework_count: number;
  products_used: Record<string, unknown> | null;
  /** Linked Module 16 ticket when the agent flagged an anomaly. */
  maintenance_ticket_id: UUID | null;
  /** Référence humaine du ticket maintenance (M16) pour l'affichage. */
  maintenance_ticket_reference?: string | null;
  is_terminal: boolean;
  is_anomaly_signaled: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

/** Wire format for `POST /housekeeping-tasks`. `actor_id` is server-resolved. */
export interface CreateHousekeepingTaskInput {
  room_id: UUID;
  type?: HousekeepingTaskType;
  priority?: HousekeepingTaskPriority;
  /** ISO date (YYYY-MM-DD). */
  scheduled_date: string;
  /** HH:MM. */
  scheduled_window_start?: string | null;
  /** HH:MM. */
  scheduled_window_end?: string | null;
  assigned_to_user_id?: UUID | null;
  notes?: string | null;
}

export interface ListHousekeepingTasksArgs {
  status?: HousekeepingTaskStatus;
  room_id?: UUID;
  assigned_to_user_id?: UUID;
  /** ISO date. */
  scheduled_date?: string;
  per_page?: number;
}
