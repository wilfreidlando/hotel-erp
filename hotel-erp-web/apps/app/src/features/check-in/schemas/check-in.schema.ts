/**
 * Zod schemas for check-in/out operations.
 *
 * Mirrors the backend FormRequest validation:
 *   - app/Http/Requests/Api/V1/Reservation/CheckInRequest.php
 *   - app/Http/Requests/Api/V1/Reservation/CheckOutRequest.php
 *
 * Sprint F5-T1 — adding Zod coverage to features that were sending raw
 * payloads. Use with `react-hook-form` + `@hookform/resolvers/zod`.
 */

import { z } from "zod";

export const checkInSchema = z.object({
  room_id: z.string().uuid("Chambre requise"),
  expected_check_out_time: z
    .string()
    .datetime({ offset: true })
    .optional()
    .nullable(),
  idempotency_key: z.string().max(64).optional(),
  notes: z.string().max(2000).optional().nullable(),
});

export type CheckInFormValues = z.infer<typeof checkInSchema>;

export const checkOutSchema = z.object({
  actual_check_out_time: z
    .string()
    .datetime({ offset: true })
    .optional()
    .nullable(),
  idempotency_key: z.string().max(64).optional(),
  notes: z.string().max(2000).optional().nullable(),
  force: z.boolean().optional(),
  // Sprint M2-T8 — satisfaction survey
  satisfaction_score: z.coerce.number().int().min(1).max(10).optional(),
  satisfaction_comment: z.string().max(2000).optional().nullable(),
});

export type CheckOutFormValues = z.infer<typeof checkOutSchema>;

export const noShowSchema = z.object({
  reason: z
    .string()
    .min(3, "Motif requis (minimum 3 caractères)")
    .max(500, "Motif trop long (max 500 caractères)"),
  idempotency_key: z.string().max(64).optional(),
});

export type NoShowFormValues = z.infer<typeof noShowSchema>;