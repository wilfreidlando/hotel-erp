/**
 * Module 5 — Integrations domain types.
 *
 * Mirrors the Laravel resource in
 * `hotel-erp-api/app/Http/Resources/Integration/IntegrationResource.php`
 * (NOT `_compatibility.ts` — those are placeholders).
 */

import type { ISODateString, UUID } from "./common";

/** Mirrors backend `IntegrationStatus`. */
export type IntegrationStatus =
  | "pending"
  | "active"
  | "disabled"
  | "failed";

/** Mirrors backend `IntegrationType`. */
export type IntegrationType =
  | "payment_stripe"
  | "payment_paypal"
  | "smartlock_salto"
  | "smartlock_onity"
  | "iptv"
  | "pms_external"
  | "generic";

export const INTEGRATION_STATUSES: IntegrationStatus[] = [
  "pending",
  "active",
  "disabled",
  "failed",
];

export const INTEGRATION_TYPES: IntegrationType[] = [
  "payment_stripe",
  "payment_paypal",
  "smartlock_salto",
  "smartlock_onity",
  "iptv",
  "pms_external",
  "generic",
];

export const INTEGRATION_TYPE_LABEL: Record<IntegrationType, string> = {
  payment_stripe: "Stripe",
  payment_paypal: "PayPal",
  smartlock_salto: "Salto KS",
  smartlock_onity: "Onity",
  iptv: "IPTV",
  pms_external: "PMS Externe",
  generic: "Générique",
};

export const INTEGRATION_TYPE_CATEGORY: Record<IntegrationType, string> = {
  payment_stripe: "Paiement",
  payment_paypal: "Paiement",
  smartlock_salto: "Smartlock",
  smartlock_onity: "Smartlock",
  iptv: "IPTV",
  pms_external: "PMS",
  generic: "Générique",
};

/** Integration resource as returned by the API. */
export interface Integration {
  id: UUID;
  type: IntegrationType;
  type_label: string;
  type_category: string;
  status: IntegrationStatus;
  name: string;
  description: string | null;
  endpoint_url: string | null;
  metadata: Record<string, unknown> | null;
  last_tested_at: ISODateString | null;
  /** True when an `IntegrationConfig` row is attached. */
  has_config: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

/** Payload for `POST /integrations`. Mirrors `RegisterIntegrationRequest`. */
export interface CreateIntegrationInput {
  type: IntegrationType;
  name: string;
  description?: string | null;
  endpoint_url?: string | null;
  /** Free-form JSON payload — validated by the backend per integration type. */
  metadata?: Record<string, unknown> | null;
}

/** Payload for `PATCH /integrations/{id}`. */
export type UpdateIntegrationInput = Partial<CreateIntegrationInput> & {
  status?: IntegrationStatus;
};

/** Mirrors backend `IncidentSeverity` — lowercase on the wire. */
export type IncidentSeverity = "warning" | "error" | "critical";

export interface IntegrationIncident {
  id: UUID;
  integration_id: UUID;
  severity: IncidentSeverity;
  message: string;
  occurred_at: ISODateString;
  resolved_at: ISODateString | null;
}
