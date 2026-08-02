import { z } from "zod";

const uuid = z.string().uuid();

export const openPosSaleSchema = z.object({
  terminal_id: uuid.optional().nullable(),
  table_id: uuid.optional().nullable(),
  folio_id: uuid.optional().nullable(),
  reservation_id: uuid.optional().nullable(),
  guest_id: uuid.optional().nullable(),
  guest_name: z.string().max(128).optional().nullable(),
  covers: z.coerce.number().int().min(1).max(50).default(1),
  channel: z.enum(["DIRECT", "ROOM_CHARGE", "WALK_IN"]).default("DIRECT"),
  notes: z.string().max(500).optional().nullable(),
  idempotency_key: uuid.optional(),
});

export type OpenPosSaleFormValues = z.infer<typeof openPosSaleSchema>;

export const addPosLineSchema = z.object({
  item_id: uuid,
  quantity: z.coerce.number().positive("Quantité > 0").default(1),
  notes: z.string().max(500).optional().nullable(),
  modifiers: z.array(z.string()).optional(),
});

export type AddPosLineFormValues = z.infer<typeof addPosLineSchema>;

export const settlePosSaleSchema = z.object({
  payments: z.array(z.object({
    method: z.enum([
      "CASH", "CARD", "BANK_TRANSFER", "CHECK", "CITY_LEDGER",
      "VOUCHER", "ONLINE_GATEWAY",
    ]),
    amount: z.coerce.number().positive(),
    provider_reference: z.string().max(255).optional().nullable(),
  })).min(1, "Au moins un paiement requis").max(8),
  tip_cents: z.coerce.number().int().min(0).optional(),
});

export type SettlePosSaleFormValues = z.infer<typeof settlePosSaleSchema>;