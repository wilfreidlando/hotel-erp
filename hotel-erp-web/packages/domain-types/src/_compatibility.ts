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

// ---- Reservations ----
// `CancelReservationInput` lives in `./reservation.ts` and is re-exported from there.
export interface CheckInReservationInput {
  performed_at: string;
  notes?: string | null;
}

// NOTE: `Integration` + `IntegrationIncident` + `CreateIntegrationInput`
// + `UpdateIntegrationInput` are not declared here anymore — they now
// live in `./integration.ts` to match the backend resource shape.
// See packages/domain-types/src/integration.ts.
