/**
 * Module 6 — Configuration domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Configuration/`.
 */

import type { ISODateString, UUID } from "./common";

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

export interface Policy {
  id: UUID;
  /** null = group-level default; non-null = establishment-scoped override. */
  establishment_id: UUID | null;
  type: PolicyType;
  code: string;
  name: string;
  description: string | null;
  /** Typed per `policy_type` — see `docs/modules/06-configuration.md`. */
  rules: Record<string, unknown>;
  priority: number;
  is_active: boolean;
  effective_from: string | null;
  effective_to: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreatePolicyInput = Omit<
  Policy,
  "id" | "created_at" | "updated_at" | "is_active"
> & {
  is_active?: boolean;
};

export type UpdatePolicyInput = Partial<CreatePolicyInput>;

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

export type CreateDocumentSequenceInput = Omit<
  DocumentSequence,
  "id" | "created_at" | "updated_at" | "next_value" | "is_active"
> & {
  next_value?: number;
  is_active?: boolean;
};

export type UpdateDocumentSequenceInput = Partial<CreateDocumentSequenceInput>;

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
  /** Surcharge rules — shape varies by provider. */
  surcharges: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreatePaymentMethodInput = Omit<
  PaymentMethod,
  "id" | "created_at" | "updated_at" | "is_active"
> & {
  is_active?: boolean;
};

export type UpdatePaymentMethodInput = Partial<CreatePaymentMethodInput>;
