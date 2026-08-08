/**
 * Zod schemas for Configuration entities.
 *
 * Mirrors the backend FormRequests:
 *   - app/Http/Requests/Api/V1/Configuration/CreateTaxRequest.php
 *   - app/Http/Requests/Api/V1/Configuration/CreateCurrencyRequest.php
 */

import { z } from "zod";

const uuid = z.string().uuid();

export const createTaxSchema = z
  .object({
    code: z.string().min(2).max(32),
    name: z.string().min(1).max(128),
    type: z.enum(["vat", "tourist_tax", "service_charge", "local"]),
    rate: z.coerce.number().min(0).max(1, "Le taux doit être entre 0 et 1"),
    min_amount: z.coerce.number().min(0).optional().nullable(),
    max_amount: z.coerce.number().min(0).optional().nullable(),
    applies_to: z.enum(["room_rate", "total", "food", "beverage", "extra"]).optional(),
    is_inclusive: z.boolean().optional(),
    effective_from: z
      .string()
      .regex(/^\d{4}-\d{2}-\d{2}$/)
      .optional()
      .nullable(),
    effective_until: z
      .string()
      .regex(/^\d{4}-\d{2}-\d{2}$/)
      .optional()
      .nullable(),
    settings: z.record(z.unknown()).optional(),
  })
  .refine(
    (data) =>
      data.effective_from === null ||
      data.effective_from === undefined ||
      data.effective_until === null ||
      data.effective_until === undefined ||
      data.effective_until >= data.effective_from,
    {
      message: "effective_until doit être >= effective_from",
      path: ["effective_until"],
    },
  );

export type CreateTaxFormValues = z.infer<typeof createTaxSchema>;

/**
 * Update schema — every field becomes optional. Built on the underlying
 * object (pre-refinement) so Zod's `.partial()` is available.
 */
export const updateTaxSchema = z.object({
  code: z.string().min(2).max(32).optional(),
  name: z.string().min(1).max(128).optional(),
  type: z.enum(["vat", "tourist_tax", "service_charge", "local"]).optional(),
  rate: z.coerce.number().min(0).max(1).optional(),
  min_amount: z.coerce.number().min(0).optional().nullable(),
  max_amount: z.coerce.number().min(0).optional().nullable(),
  applies_to: z.enum(["room_rate", "total", "food", "beverage", "extra"]).optional(),
  is_inclusive: z.boolean().optional(),
  effective_from: z
    .string()
    .regex(/^\d{4}-\d{2}-\d{2}$/)
    .optional()
    .nullable(),
  effective_until: z
    .string()
    .regex(/^\d{4}-\d{2}-\d{2}$/)
    .optional()
    .nullable(),
  settings: z.record(z.unknown()).optional(),
});

export type UpdateTaxFormValues = z.infer<typeof updateTaxSchema>;

export const createCurrencySchema = z.object({
  code: z.string().length(3, "Code ISO 4217 (3 lettres)"),
  name: z.string().min(1).max(128),
  symbol: z.string().max(8),
  decimal_places: z.coerce.number().int().min(0).max(6).default(2),
  decimal_separator: z.string().length(1).optional(),
  thousands_separator: z.string().length(1).optional(),
  symbol_position: z.enum(["before", "after"]).optional(),
  exchange_rate_to_base: z.coerce.number().min(0).optional().nullable(),
  base_currency: z.string().length(3).optional().nullable(),
  is_base: z.boolean().optional(),
  settings: z.record(z.unknown()).optional(),
});

export type CreateCurrencyFormValues = z.infer<typeof createCurrencySchema>;

export const updateCurrencySchema = createCurrencySchema.partial();

export type UpdateCurrencyFormValues = z.infer<typeof updateCurrencySchema>;

export const createDocumentSequenceSchema = z.object({
  document_type: z.enum([
    "invoice",
    "credit_note",
    "quote",
    "contract",
    "registration_card",
  ]),
  prefix: z.string().max(8).optional(),
  padding: z.coerce.number().int().min(2).max(12).default(6),
  reset_strategy: z.enum(["yearly", "continuous"]).default("yearly"),
});

export type CreateDocumentSequenceFormValues = z.infer<
  typeof createDocumentSequenceSchema
>;