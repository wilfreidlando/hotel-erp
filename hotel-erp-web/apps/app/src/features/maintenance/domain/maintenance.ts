/**
 * Module 16 — Maintenance ticket domain helpers.
 *
 * Mirrors the labels and business rules encoded in the Laravel backend:
 *   hotel-erp-api/app/Domain/Maintenance/Models/MaintenanceTicketStatus.php
 *   hotel-erp-api/app/Domain/Maintenance/Models/MaintenancePriority.php
 *   hotel-erp-api/app/Domain/Maintenance/Actions/CloseMaintenanceTicketAction.php
 *
 * The frontend is a faithful representation of the backend — never the
 * other way around.
 */

import type {
  MaintenancePriority,
  MaintenanceTicketStatus,
} from "@hotel-erp/domain-types";

/**
 * Mirrors `MaintenanceTicketStatus::label()` (back end i18n is FR).
 * Status values are the same whether the enum case is terminal or not.
 */
export const TICKET_STATUS_LABELS: Record<MaintenanceTicketStatus, string> = {
  OPEN: "Ouvert",
  IN_PROGRESS: "En cours",
  RESOLVED: "Résolu",
  CLOSED: "Fermé",
  CANCELLED: "Annulé",
};

/**
 * Terminal statuses absorb any further transition.
 * Mirrors `MaintenanceTicketStatus::isTerminal()`.
 */
export const TERMINAL_STATUSES: ReadonlySet<MaintenanceTicketStatus> = new Set([
  "CLOSED",
  "CANCELLED",
]);

export function isTerminalStatus(status: MaintenanceTicketStatus): boolean {
  return TERMINAL_STATUSES.has(status);
}

/** Mirrors `MaintenancePriority::label()` and the SLA in hours. */
export const PRIORITY_LABELS: Record<MaintenancePriority, string> = {
  LOW: "Basse",
  NORMAL: "Normale",
  HIGH: "Haute",
  URGENT: "Urgente",
};

/** Same SLA window as `MaintenancePriority::slaHours()` — backend authoritative. */
export const PRIORITY_SLA_HOURS: Record<MaintenancePriority, number> = {
  URGENT: 1,
  HIGH: 4,
  NORMAL: 24,
  LOW: 72,
};

/** Color hint per status for the UI tints (visual only). */
export const STATUS_TONE: Record<
  MaintenanceTicketStatus,
  "info" | "warning" | "success" | "danger" | "muted" | "neutral" | "gold"
> = {
  OPEN: "warning",
  IN_PROGRESS: "info",
  RESOLVED: "gold",
  CLOSED: "success",
  CANCELLED: "muted",
};

/** Color hint per priority (visual only). */
export const PRIORITY_TONE: Record<
  MaintenancePriority,
  "muted" | "neutral" | "warning" | "danger"
> = {
  LOW: "muted",
  NORMAL: "neutral",
  HIGH: "warning",
  URGENT: "danger",
};

/**
 * Backend transitions available in the API surface. The state machine
 * is encoded in `MaintenanceTicketStatus::canTransitionTo()` on the
 * backend; the UI mirrors it so a button only renders when the
 * corresponding transition is reachable.
 *
 * Mapped to backend endpoints:
 *   - start   → `POST /maintenance-tickets/{id}/start`   (OPEN → IN_PROGRESS)
 *   - resolve → `POST /maintenance-tickets/{id}/resolve` (IN_PROGRESS → RESOLVED)
 *   - close   → `POST /maintenance-tickets/{id}/close`   (RESOLVED → CLOSED)
 *   - cancel  → `POST /maintenance-tickets/{id}/cancel`  (any non-terminal → CANCELLED)
 */
export interface AvailableActions {
  start: boolean;
  resolve: boolean;
  close: boolean;
  cancel: boolean;
}

export function availableActions(
  status: MaintenanceTicketStatus,
): AvailableActions {
  return {
    start: status === "OPEN",
    resolve: status === "IN_PROGRESS",
    close: status === "RESOLVED",
    cancel: !isTerminalStatus(status),
  };
}

/** Helper for relative-time chips on the list page. */
export function formatDate(iso: string | null | undefined): string {
  if (!iso) return "—";
  return new Date(iso).toLocaleString("fr-FR", {
    dateStyle: "short",
    timeStyle: "short",
  });
}
