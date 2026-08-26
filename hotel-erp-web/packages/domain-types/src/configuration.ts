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

export interface ListTaxesArgs {
  status?: TaxStatus;
  per_page?: number;
}

// ---- Policies ------------------------------------------------------------
//
// Chantier 29 — M6-É8 : la liste précédente (deposit/no_show/child/
// extra_bed/smoking/pet/tax/service_fee/city_tax/vat) ne correspondait
// à aucun type réellement enregistré côté backend — seuls
// cancellation/guarantee coïncidaient. Les 12 clés réelles viennent de
// `PolicyController::POLICY_TYPES` (chaque type mappe sa propre table
// dédiée : cancellation_policies, guarantee_policies, no_show_policies,
// modification_policies, children_policies, pets_policies,
// age_policies, early_late_policies, damage_deposit_policies,
// payment_methods, supported_languages, public_holidays).
//
// Le formulaire générique (`code`, `name`, `description`, `is_active`
// + bucket `extras`) reste un pis-aller : chaque type a ses propres
// champs obligatoires (ex. cancellation exige `free_cancellation_hours`
// + `penalty_type`), portés par `extras` et aplatis au niveau racine
// avant envoi (voir `useUpsertPolicy`). Un DTO dédié par type reste à
// faire — hors périmètre de ce lot de correction de raccordement.

export type PolicyType =
  | "cancellation"
  | "guarantee"
  | "no-show"
  | "modification"
  | "children"
  | "pets"
  | "age"
  | "early-late"
  | "damage-deposit"
  // Chantier 30 (25 août 2026) — M6-É1 : politiques attendues depuis
  // l'origine de la fiche M06, jamais construites jusqu'ici.
  // (D-082 : « transfert » et « suspension » retirés — pas des
  // concepts de politique distincts, voir ModificationPolicy/M9-É25.)
  | "overbooking"
  | "group-booking"
  | "refund"
  | "payment-method"
  | "language"
  | "public-holiday";

/**
 * Champs communs à tous les types de politique, plus un bucket
 * `extras` portant les champs propres au type (aplatis au niveau
 * racine côté requête HTTP — voir `useUpsertPolicy`).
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

// Chantier 29 — M6-É10 : l'ancienne liste (invoice/receipt/quote/
// credit_note/proforma/reservation) ne correspondait à aucune valeur
// acceptée par `DocumentSequenceController` (`in:invoice,credit_note,
// quote,contract,registration_card`) — "receipt"/"proforma" 422ent à
// la création, "contract"/"registration_card" étaient inatteignables
// depuis l'écran. Alignée sur l'énumération réelle.
export type DocumentType =
  | "invoice"
  | "credit_note"
  | "quote"
  | "contract"
  | "registration_card";

// Chantier 29 — M6-É10 : `suffix`/`next_value`/`is_active`/
// `reset_period` n'existent pas sur `App\Domain\Configuration\Models\
// DocumentSequence` (colonnes réelles : `prefix`, `padding`,
// `reset_strategy`, `last_value`, `last_year`) — confirmé par lecture
// directe du modèle. Le contrôleur sérialise le modèle brut, sans
// Resource dédiée.
export interface DocumentSequence {
  id: UUID;
  establishment_id: UUID;
  document_type: DocumentType;
  prefix: string;
  padding: number;
  reset_strategy: "yearly" | "continuous";
  last_value: number;
  last_year: number;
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
// Chantier 29 — M6-É9 : il n'existe aucun `PaymentMethodController` —
// confirmé (aucune route enregistrée). Le mécanisme réel est le
// sous-type `payment-method` du dispatch `PolicyController`
// (table `payment_methods`, modèle `App\Domain\Configuration\Models\
// PaymentMethod`) — déjà utilisé par ailleurs (garantie, caution…).
// `provider`/`surcharges` ci-dessous n'ont jamais existé côté serveur ;
// remplacés par les champs réellement validés par
// `PolicyController::POLICY_TYPES['payment-method']`.
//
// `type` est conservé mais devient optionnel : le check-in
// (`payment-dialog.tsx`, M14/M30) l'utilise pour classer un moyen de
// paiement configuré dans l'énumération fermée d'encaissement — mais
// la table `payment_methods` ne porte aujourd'hui aucune colonne pour
// cette classification. Liaison M6↔M14/M30 signalée, non tranchée
// dans ce lot (voir M6-É9 dans la fiche module).

/**
 * SCREAMING_SNAKE_CASE — matches the wire format produced by the
 * backend `CreatePaymentInput` (M14/M30 encaissement), not the M6
 * `payment_methods` catalogue (which has no such column today).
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
  description: string | null;
  /** Non porté par la table réelle aujourd'hui — voir note ci-dessus. */
  type?: PaymentMethodType | null;
  is_active: boolean;
  is_default: boolean;
  /** Display order in selector lists (ascending). */
  display_order: number;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreatePaymentMethodInput = {
  code: string;
  name: string;
  description?: string | null;
  is_active?: boolean;
  is_default?: boolean;
  display_order?: number;
  settings?: Record<string, unknown> | null;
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
// Le contrôleur sérialise le modèle `RoleThreshold` brut, sans Resource
// dédiée (confirmé par lecture directe — pas de
// `RoleThresholdResource.php`). Drives workflow validation (Module 8 /
// Module 33) — e.g. "any purchase above X must be approved by Y".
//
// Chantier 29 — M6-É11 : `approval_required_above` était typé
// `boolean` côté front alors que
// `CreateRoleThresholdInput.php`/`UpdateRoleThresholdInput.php`
// déclarent `#[Max(64)] ?string`. Corrigé en chaîne pour correspondre
// au fil réel ; le Switch de l'écran envoie désormais "1"/null au lieu
// d'un booléen JS. **Signalé, non tranché** : la vraie sémantique de
// ce champ (identifiant de rôle approbateur ? simple indicateur
// oui/non stocké en chaîne ?) reste ambiguë côté métier — à arbitrer.

export type ThresholdType = "amount" | "percentage" | "duration" | "count";

export interface RoleThreshold {
  id: UUID;
  establishment_id: UUID;
  role_code: string;
  permission: string;
  resource_type: string | null;
  threshold_type: ThresholdType;
  threshold_value: string | null;
  threshold_min: string | null;
  currency: string | null;
  context: Record<string, unknown> | null;
  approval_required_above: string | null;
  status: "active" | "inactive" | "draft";
  conditions: Record<string, unknown> | null;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateRoleThresholdInput = {
  role_code: string;
  permission: string;
  resource_type?: string | null;
  threshold_type: ThresholdType;
  threshold_value?: string | null;
  threshold_min?: string | null;
  currency?: string | null;
  approval_required_above?: string | null;
};

export type UpdateRoleThresholdInput = Partial<CreateRoleThresholdInput>;

// ---- Email templates (M6) --------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Configuration/EmailTemplateResource.php`.
// Chantier 29 — M6-É14 : le commentaire précédent affirmait que « les
// modèles SMS ont été retirés (aucune passerelle externe configurée) »
// — faux : `SmsTemplateController` existe et porte un CRUD complet
// (`store`/`update` ajoutés par un hotfix Sprint HF1ter CONF-T8),
// l'authoring d'un gabarit SMS ne dépend d'aucune passerelle (seul
// l'envoi réel en dépendrait). Type ajouté ci-dessous, jusqu'ici
// absent côté front malgré un backend prêt. WhatsApp reste
// légitimement différé (`whatsapp.ts`, Sprint 3) — l'intégration Meta
// Business, elle, dépend réellement d'une passerelle externe.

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

// ---- SMS templates (M6) -----------------------------------------------
//
// Mirrors the inline validation in `SmsTemplateController::store/update`
// (no dedicated FormRequest / Resource class on the backend).

export interface SmsTemplate {
  id: UUID;
  establishment_id: UUID;
  name: string;
  trigger: string;
  content: string;
  /** BCP-47 language tag, ex. `fr`, `en`. */
  language: string;
  status: "draft" | "active" | "archived";
  variables: Record<string, unknown> | null;
  conditions: Record<string, unknown> | null;
  is_default: boolean;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateSmsTemplateInput = {
  name: string;
  trigger: string;
  content: string;
  language?: string;
  variables?: Record<string, unknown> | null;
  conditions?: Record<string, unknown> | null;
  is_default?: boolean;
  settings?: Record<string, unknown> | null;
};

export type UpdateSmsTemplateInput = Partial<CreateSmsTemplateInput> & {
  status?: "draft" | "active" | "archived";
};

export interface ListSmsTemplatesArgs {
  trigger?: string;
  language?: string;
  status?: "draft" | "active" | "archived";
}

// ---- Workflows d'approbation (M6/M33) ------------------------------------
//
// Chantier 30 — catalogue FERMÉ : trois workflows seedés à la création
// de l'établissement (`DefaultWorkflowSeeder`, backend), jamais créés
// ni supprimés depuis l'écran — un workflow sans point d'accroche
// câblé dans le code métier ne serait jamais réellement pris en
// compte. Seuls le seuil (`conditions`), le rôle approbateur d'une
// étape et son état actif/inactif sont réglables.

export interface WorkflowConditionRule {
  field: string;
  operator: "eq" | "neq" | "gt" | "gte" | "lt" | "lte" | "in" | "not_in" | "contains" | "exists";
  value: unknown;
}

export interface WorkflowStep {
  id: UUID;
  workflow_definition_id: UUID;
  name: string;
  step_order: number;
  step_type: "approval" | "notification" | "condition" | "action" | "external";
  approver_type: "role" | "user" | "department_head" | "manager" | "specific" | null;
  approver_id: string | null;
  status: "active" | "inactive";
}

export interface Workflow {
  id: UUID;
  establishment_id: UUID;
  name: string;
  code: string;
  entity_type: string;
  trigger_event: string;
  description: string | null;
  status: "draft" | "active" | "archived";
  conditions: WorkflowConditionRule[] | null;
  steps?: WorkflowStep[];
}

export type UpdateWorkflowConditionsInput = {
  conditions: WorkflowConditionRule[];
};

export type UpdateWorkflowStatusInput = {
  status: "draft" | "active" | "archived";
};

export type UpdateWorkflowStepInput = {
  approver_id?: string | null;
  status?: "active" | "inactive";
};
