import { z } from "zod";

const uuid = z.string().uuid();

export const blockRoomSchema = z.object({
  reason: z.enum(["MAINTENANCE", "OUT_OF_ORDER", "DIRTY", "VIP_HOLD", "STAFF_HOLD"]),
  blocked_until: z.string().datetime({ offset: true }).optional().nullable(),
  notes: z.string().max(2000).optional().nullable(),
});

export type BlockRoomFormValues = z.infer<typeof blockRoomSchema>;

export const setRoomStatusSchema = z.object({
  status: z.enum([
    "VACANT_CLEAN",
    "OCCUPIED_CLEAN",
    "OCCUPIED_DIRTY",
    "VACANT_DIRTY",
    "VACANT_INSPECTED",
    "OUT_OF_SERVICE",
    "OUT_OF_ORDER",
    "BLOCKED",
  ]),
  reason: z.string().max(2000).optional().nullable(),
});

export type SetRoomStatusFormValues = z.infer<typeof setRoomStatusSchema>;

export const transferRoomSchema = z.object({
  target_room_id: uuid,
  reason: z.string().max(500).optional().nullable(),
});

export type TransferRoomFormValues = z.infer<typeof transferRoomSchema>;