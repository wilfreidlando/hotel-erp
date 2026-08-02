/**
 * Zod schemas for Folio and Payment operations.
 *
 * Mirrors the backend:
 *   - app/Domain/Billing/Actions/Inputs/CreatePaymentInput.php
 *   - app/Domain/Folio/Actions/Inputs/PostChargeInput.php
 */

import { z } from "zod";

const uuid = z.string().uuid();

export const postChargeSchema = z.object({
  folio_id: uuid,
  description: z.string().min(1).max(500),
  quantity: z.coerce.number().int().min(1).max(999).default(1),
  unit_price_cents: z.coerce.number().int().min(0),
  tax_id: uuid.optional().nullable(),
  source: z
    .enum([
      "ROOM_CHARGE",
      "POS",
      "SPA",
      "MINIBAR",
      "ROOM_SERVICE",
      "PARKING",
      "LAUNDRY",
      "MANUAL",
      "TAX",
      "OTHER",
    ])
    .optional(),
  source_reference: z.string().max(255).optional(),
  source_refs: z.record(z.string()).optional(),
  posted_by_user_id: uuid.optional(),
});

export type PostChargeFormValues = z.infer<typeof postChargeSchema>;

export const recordPaymentSchema = z.object({
  folio_id: uuid,
  invoice_id: uuid.optional().nullable(),
  split_invoice_id: uuid.optional().nullable(),
  method: z.enum([
    "CASH",
    "CARD",
    "BANK_TRANSFER",
    "CHECK",
    "CITY_LEDGER",
    "VOUCHER",
    "ONLINE_GATEWAY",
  ]),
  amount: z.coerce.number().positive("Le montant doit être > 0"),
  currency: z.string().length(3),
  kind: z.enum(["SETTLEMENT", "DEPOSIT", "PARTIAL", "REFUND", "ADJUSTMENT"]).default("SETTLEMENT"),
  provider_reference: z.string().max(255).optional(),
  card_brand: z.string().max(32).optional(),
  card_last4: z.string().length(4).optional(),
  idempotency_key: uuid.optional(),
  received_by_user_id: uuid.optional(),
  notes: z.string().max(2000).optional().nullable(),
});

export type RecordPaymentFormValues = z.infer<typeof recordPaymentSchema>;