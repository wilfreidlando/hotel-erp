/**
 * Zod schemas for Reservation operations.
 *
 * Mirrors the backend FormRequest:
 *   - app/Http/Requests/Api/V1/Reservation/CreateReservationRequest.php
 *
 * Sprint F5-T1 — Zod coverage for reservation creation.
 */

import { z } from "zod";

const uuid = z.string().uuid();

export const createReservationSchema = z.object({
  reference: z.string().max(40),
  source: z.enum(["DIRECT", "OTA", "BOOKING_ENGINE", "AGENT", "GROUP"]).optional(),
  channel: z.string().max(64).optional(),
  guest_id: uuid.optional().nullable(),
  guest_full_name: z.string().min(1).max(200),
  guest_email: z.string().email().max(200).optional().nullable(),
  guest_phone: z.string().max(40).optional().nullable(),
  guest_locale: z.string().max(8).optional(),
  guest_country_code: z.string().length(2).optional(),
  check_in_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, "Date YYYY-MM-DD requise"),
  check_out_date: z
    .string()
    .regex(/^\d{4}-\d{2}-\d{2}$/, "Date YYYY-MM-DD requise"),
  adults: z.coerce.number().int().min(1).max(20).default(1),
  children: z.coerce.number().int().min(0).max(20).default(0),
  infants: z.coerce.number().int().min(0).max(20).default(0),
  room_category_id: uuid.optional().nullable(),
  rate_plan_id: uuid.optional().nullable(),
  currency: z.string().length(3).optional(),
  special_requests: z.string().max(2000).optional().nullable(),
  metadata: z.record(z.unknown()).optional(),
  created_offline: z.boolean().optional(),
  terminal_id: z.string().max(64).optional(),
  idempotency_key: uuid.optional(),
  lamport_seq: z.coerce.number().int().min(0).optional(),
}).refine((data) => data.check_out_date > data.check_in_date, {
  message: "La date de départ doit être après la date d'arrivée",
  path: ["check_out_date"],
});

export type CreateReservationFormValues = z.infer<typeof createReservationSchema>;

export const reservationActionSchema = z.object({
  reason: z.string().max(500).optional(),
  idempotency_key: uuid.optional(),
});

export type ReservationActionFormValues = z.infer<typeof reservationActionSchema>;

export const quoteRequestSchema = z.object({
  rate_plan_id: uuid,
  room_category_id: uuid.optional(),
  check_in_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/),
  check_out_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/),
});

export type QuoteRequestFormValues = z.infer<typeof quoteRequestSchema>;