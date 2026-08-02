import { z } from "zod";

const uuid = z.string().uuid();

export const createHousekeepingTaskSchema = z.object({
  room_id: uuid,
  task_type: z.enum([
    "CLEAN",
    "INSPECT",
    "TURNDOWN",
    "AMENITY_RESTOCK",
    "MINIBAR_CHECK",
    "LAUNDRY_PICKUP",
    "OTHER",
  ]),
  priority: z.coerce.number().int().min(1).max(5).default(3),
  assigned_user_id: uuid.optional().nullable(),
  notes: z.string().max(2000).optional().nullable(),
  scheduled_for: z.string().datetime({ offset: true }).optional().nullable(),
});

export type CreateHousekeepingTaskFormValues = z.infer<typeof createHousekeepingTaskSchema>;

export const updateHousekeepingTaskSchema = z.object({
  status: z.enum(["PENDING", "IN_PROGRESS", "COMPLETED", "SKIPPED", "CANCELLED"]).optional(),
  notes: z.string().max(2000).optional().nullable(),
  completed_at: z.string().datetime({ offset: true }).optional().nullable(),
});

export type UpdateHousekeepingTaskFormValues = z.infer<typeof updateHousekeepingTaskSchema>;