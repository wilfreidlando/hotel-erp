/**
 * Forward-compatible input / aggregate types for modules that aren't
 * fully implemented in V1. Kept here so the api-client compiles; once
 * the Laravel side lands the corresponding resources, these can be
 * replaced with the real types.
 */

import type { UUID } from "./common";

// ---- Terminals ----
export interface CreateTerminalInput {
  establishment_id: UUID;
  name: string;
  type: "RECEPTION" | "HOUSEKEEPING" | "MAINTENANCE" | "POS" | "KIOSK";
  public_key: string;
}

// ---- Integrations ----
export interface Integration {
  id: UUID;
  establishment_id: UUID;
  provider: string;
  status: "ACTIVE" | "INACTIVE" | "ERROR";
  config: Record<string, unknown>;
  last_sync_at: string | null;
}
export interface IntegrationIncident {
  id: UUID;
  integration_id: UUID;
  severity: "INFO" | "WARNING" | "ERROR" | "CRITICAL";
  message: string;
  occurred_at: string;
  resolved_at: string | null;
}
export interface CreateIntegrationInput {
  provider: string;
  config: Record<string, unknown>;
}
export interface UpdateIntegrationInput extends Partial<CreateIntegrationInput> {}

// ---- Reservations ----
// `CancelReservationInput` lives in `./reservation.ts` and is re-exported from there.
export interface CheckInReservationInput {
  performed_at: string;
  notes?: string | null;
}
