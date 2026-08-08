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

/**
 * SCREAMING_SNAKE_CASE — matches the wire format produced by the
 * backend enum (`PaymentMethodType` PHP-backed enum). Pages use these
 * literals everywhere; keep them in sync with the API resource.
 */
export type PaymentMethodType =
  | "CASH"
  | "CARD"
  | "BANK_TRANSFER"
  | "CHECK"
  | "CITY_LEDGER"
  | "VOUCHER"
  | "ONLINE_GATEWAY"
  | "OTHER";

export interface PaymentMethod {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  type: PaymentMethodType;
  /** Optional provider integration (e.g. Stripe, Adyen). */
  provider: string | null;
  is_active: boolean;
  /** Display order in selector lists (ascending). */
  display_order: number;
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

// ---- Currencies --------------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/CurrencyResource.php`.

export type CurrencySymbolPosition = "before" | "after";

export interface Currency {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  symbol: string;
  decimal_places: number;
  decimal_separator: string;
  thousands_separator: string;
  symbol_position: CurrencySymbolPosition;
  exchange_rate_to_base: string;
  base_currency: string | null;
  is_base: boolean;
  status: "active" | "inactive" | "draft";
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateCurrencyInput = {
  code: string;
  name: string;
  symbol: string;
  decimal_places?: number;
  decimal_separator?: string;
  thousands_separator?: string;
  symbol_position?: CurrencySymbolPosition;
  exchange_rate_to_base?: string;
  is_base?: boolean;
};

export type UpdateCurrencyInput = Partial<CreateCurrencyInput>;

// ---- Rate periods (seasons / sales windows) --------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/RatePeriodResource.php`.

export type RatePeriodSeason =
  | "high"
  | "low"
  | "shoulder"
  | "event"
  | "holiday";

export interface RatePeriod {
  id: UUID;
  establishment_id: UUID;
  name: string;
  code: string;
  season: RatePeriodSeason;
  start_date: string | null;
  end_date: string | null;
  priority: number;
  adjustment_percent: string;
  is_override: boolean;
  status: "active" | "inactive" | "draft";
  day_of_week_override: Record<string, unknown> | null;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateRatePeriodInput = {
  name: string;
  code: string;
  season: RatePeriodSeason;
  start_date?: string | null;
  end_date?: string | null;
  priority?: number;
  adjustment_percent?: string;
  is_override?: boolean;
};

export type UpdateRatePeriodInput = Partial<CreateRatePeriodInput>;

export interface ListRatePeriodsArgs {
  establishment_id?: UUID;
  /** Filter by season kind (string-typed so the wire enum can evolve). */
  season?: RatePeriodSeason;
  page?: number;
  per_page?: number;
}

// ---- Document templates ------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/DocumentTemplateResource.php`.

export type DocumentTemplateFormat = "html" | "markdown" | "blade";

export interface DocumentTemplate {
  id: UUID;
  establishment_id: UUID;
  name: string;
  /** e.g. `invoice`, `receipt`, `contract`, `registration_card`. */
  type: string;
  language: string;
  content: string;
  format: DocumentTemplateFormat;
  is_default: boolean;
  status: "active" | "inactive" | "draft";
  variables: Record<string, unknown> | null;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateDocumentTemplateInput = {
  name: string;
  type: string;
  language: string;
  content: string;
  format: DocumentTemplateFormat;
  is_default?: boolean;
  variables?: Record<string, unknown> | null;
};

export type UpdateDocumentTemplateInput = Partial<CreateDocumentTemplateInput>;

// ---- Role thresholds --------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/RoleThresholdResource.php`.
// Drives workflow validation (Module 8 / Module 33) — e.g. "any
// purchase above X must be approved by Y".

export type ThresholdType = "amount" | "percentage" | "duration" | "count";

export interface RoleThreshold {
  id: UUID;
  establishment_id: UUID;
  role_code: string;
  permission: string;
  resource_type: string;
  threshold_type: ThresholdType;
  threshold_value: string | null;
  threshold_min: string | null;
  currency: string | null;
  context: Record<string, unknown> | null;
  approval_required_above: boolean;
  status: "active" | "inactive" | "draft";
  conditions: Record<string, unknown> | null;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateRoleThresholdInput = {
  role_code: string;
  permission: string;
  resource_type: string;
  threshold_type: ThresholdType;
  threshold_value?: string | null;
  threshold_min?: string | null;
  currency?: string | null;
  approval_required_above?: boolean;
};

export type UpdateRoleThresholdInput = Partial<CreateRoleThresholdInput>;

// ---- Email templates (M6) --------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/EmailTemplateResource.php`.
// SMS templates have been removed (no external gateway configured).
// WhatsApp templates live in `whatsapp.ts` (Sprint 3) — frontend
// stub today, gateway integration to come.

export interface EmailTemplate {
  id: UUID;
  establishment_id: UUID;
  name: string;
  /** Event-driven trigger (e.g. `booking.confirmed`, `checkin.welcome`). */
  trigger: string;
  subject: string;
  body_text: string | null;
  body_html: string | null;
  /** BCP-47 language tag — ex. `fr`, `en`, `es`. */
  language: string;
  from_name: string | null;
  from_address: string | null;
  reply_to: string | null;
  status: "active" | "inactive" | "draft";
  variables: Record<string, unknown> | null;
  conditions: Record<string, unknown> | null;
  is_default: boolean;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateEmailTemplateInput = {
  name: string;
  trigger: string;
  subject: string;
  body_text?: string | null;
  body_html?: string | null;
  language: string;
  from_name?: string | null;
  from_address?: string | null;
  reply_to?: string | null;
  is_default?: boolean;
  variables?: Record<string, unknown> | null;
  conditions?: Record<string, unknown> | null;
};

export type UpdateEmailTemplateInput = Partial<CreateEmailTemplateInput>;

export interface ListEmailTemplatesArgs {
  trigger?: string;
  language?: string;
  status?: "active" | "inactive" | "draft";
}
