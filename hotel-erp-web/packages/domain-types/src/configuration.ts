/**
 * Module 6 — Configuration domain types.
 *
 * Source of truth: `hotel-erp-api/app/Http/Resources/Configuration/`
 * + `app/Http/Controllers/Api/V1/Configuration/*`.
 *
 * ⚠ Known schema drift (TODO ADR-0023 / sprint backlog):
 *   - Policy : backend exposes 12 typed sub-resources. The
 *     `Policy.rules: Record<string, unknown>` field below is a
 *     fantasy — kept for backwards compatibility with the legacy
 *     `policy_types` table that no longer exists.
 *   - PaymentMethod : no `PaymentMethodController.php` exists yet.
 *     The wire format below is a placeholder.
 *   - DocumentSequence : backend uses `reset_strategy` and a different
 *     `document_type` enum than the legacy `DocumentType` below.
 */

import type { ISODateString, UUID } from "./common";

// ---- Tax (M6 catalog) ----------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/TaxResource.php`.
// Rate is stored as decimal(4) on the backend: "0.2000" for 20% TVA.

export type TaxStatus = "draft" | "active" | "inactive";

export type TaxAppliesTo = "ROOM" | "FNB" | "SPA" | "ALL" | "EXTRA";

/** Backend VARCHAR values from {@see \App\Domain\Configuration\Models\Tax::TYPE_*}. */
export type TaxBackendType =
  | "vat"
  | "tourist_tax"
  | "service_charge"
  | "local";

export interface Tax {
  id: UUID;
  establishment_id: UUID;
  name: string;
  code: string;
  type: TaxBackendType;
  /** Decimal rate, e.g. `0.2000` for 20% TVA. */
  rate: string;
  min_amount: string | null;
  max_amount: string | null;
  applies_to: TaxAppliesTo;
  is_inclusive: boolean;
  status: TaxStatus;
  effective_from: string | null;
  effective_until: string | null;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

/**
 * Wire format for `POST /api/v1/configuration/taxes`. `establishment_id`
 * is server-resolved from the `X-Establishment-Id` header — never send
 * it from the client.
 */
export type CreateTaxInput = {
  name: string;
  code: string;
  type: TaxBackendType;
  rate: string;
  applies_to: TaxAppliesTo;
  min_amount?: string | null;
  max_amount?: string | null;
  is_inclusive?: boolean;
  status?: TaxStatus;
  effective_from?: string | null;
  effective_until?: string | null;
  settings?: Record<string, unknown> | null;
};

export type UpdateTaxInput = Partial<CreateTaxInput>;

// ---- Policies ------------------------------------------------------------
//
// ADR-0023 : backend has 12 typed policy sub-resources. The frontend
// can only carry the common fields (`code`, `name`, `description`,
// `is_active`) plus a `extras` JSON bucket until each sub-resource
// gets its own typed DTO.

export type PolicyType =
  | "cancellation"
  | "guarantee"
  | "deposit"
  | "no_show"
  | "child"
  | "extra_bed"
  | "smoking"
  | "pet"
  | "tax"
  | "service_fee"
  | "city_tax"
  | "vat";

/**
 * Legacy / placeholder. Returns the common fields every policy
 * resource exposes, plus an `extras` bucket for per-type columns.
 * Will be replaced by 12 distinct DTOs in ADR-0023.
 */
export interface Policy {
  id: UUID;
  establishment_id: UUID | null;
  type: PolicyType;
  code: string;
  name: string;
  description: string | null;
  /** Per-type extras — opaque until ADR-0023 lands. */
  extras: Record<string, unknown>;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface CreatePolicyInput {
  code: string;
  name: string;
  description?: string | null;
  is_active?: boolean;
  extras?: Record<string, unknown>;
}

export type UpdatePolicyInput = Partial<CreatePolicyInput>;

// ---- Document sequences -------------------------------------------------
//
// `DocumentSequence` uses legacy shape; the wire format below uses the
// new `reset_strategy` + tighter `BackendDocumentType` enum.

export type DocumentType =
  | "invoice"
  | "receipt"
  | "quote"
  | "credit_note"
  | "proforma"
  | "reservation";

export interface DocumentSequence {
  id: UUID;
  establishment_id: UUID;
  document_type: DocumentType;
  prefix: string;
  suffix: string | null;
  next_value: number;
  padding: number;
  reset_period: "never" | "yearly" | "monthly";
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type BackendDocumentType =
  | "invoice"
  | "credit_note"
  | "quote"
  | "contract"
  | "registration_card";

export type BackendResetStrategy = "yearly" | "continuous";

export interface CreateDocumentSequenceInput {
  document_type: BackendDocumentType;
  prefix: string;
  padding?: number;
  reset_strategy?: BackendResetStrategy;
}

export type UpdateDocumentSequenceInput = Partial<CreateDocumentSequenceInput>;

// ---- Payment methods ----------------------------------------------------
//
// ⚠ No `PaymentMethodController.php` exists. Wire format below is a
// placeholder; do NOT ship without backend support.

export type PaymentMethodType =
  | "cash"
  | "card"
  | "transfer"
  | "cheque"
  | "voucher"
  | "other";

export interface PaymentMethod {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  type: PaymentMethodType;
  /** Optional provider integration (e.g. Stripe, Adyen). */
  provider: string | null;
  is_active: boolean;
  /** Surcharge rules — shape varies per provider. */
  surcharges: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreatePaymentMethodInput = {
  code: string;
  name: string;
  type: PaymentMethodType;
  provider?: string | null;
  surcharges?: Record<string, unknown> | null;
  is_active?: boolean;
};

export type UpdatePaymentMethodInput = Partial<CreatePaymentMethodInput>;
