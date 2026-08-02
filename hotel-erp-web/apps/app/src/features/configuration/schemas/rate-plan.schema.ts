import { z } from "zod";

const uuid = z.string().uuid();

export const createDocumentSequenceSchema = z.object({
  document_type: z.enum([
    "invoice",
    "credit_note",
    "quote",
    "contract",
    "registration_card",
  ]),
  prefix: z.string().max(8).optional().nullable(),
  suffix: z.string().max(8).optional().nullable(),
  padding: z.coerce.number().int().min(2).max(12).default(6),
  reset_strategy: z.enum(["yearly", "continuous"]).default("yearly"),
});

export type CreateDocumentSequenceFormValues = z.infer<typeof createDocumentSequenceSchema>;

export const createRatePlanSchema = z.object({
  code: z.string().min(2).max(32),
  name: z.string().min(1).max(128),
  description: z.string().max(2000).optional().nullable(),
  type: z.enum(["BAR", "PACKAGE", "MEMBERSHIP", "CORPORATE", "SEASONAL"]),
  base_price: z.coerce.number().positive(),
  currency: z.string().length(3),
  valid_from: z.string().regex(/^\d{4}-\d{2}-\d{2}$/),
  valid_until: z.string().regex(/^\d{4}-\d{2}-\d{2}$/).optional().nullable(),
  min_length_of_stay: z.coerce.number().int().min(1).default(1),
  max_length_of_stay: z.coerce.number().int().positive().optional().nullable(),
  room_category_ids: z.array(uuid).optional(),
  is_active: z.boolean().default(true),
});

export type CreateRatePlanFormValues = z.infer<typeof createRatePlanSchema>;

export const setDailyRateSchema = z.object({
  rate_plan_id: uuid,
  room_category_id: uuid,
  date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/),
  price: z.coerce.number().positive(),
});

export type SetDailyRateFormValues = z.infer<typeof setDailyRateSchema>;