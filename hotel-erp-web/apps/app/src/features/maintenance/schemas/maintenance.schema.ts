import { z } from "zod";

const uuid = z.string().uuid();

export const createMaintenanceTicketSchema = z.object({
  room_id: uuid.optional().nullable(),
  title: z.string().min(3, "Titre requis (min 3 caractères)").max(200),
  description: z.string().min(10, "Description requise (min 10 caractères)").max(5000),
  priority: z.enum(["LOW", "NORMAL", "HIGH", "URGENT"]).default("NORMAL"),
  category: z.enum([
    "PLUMBING",
    "ELECTRICAL",
    "HVAC",
    "FURNITURE",
    "APPLIANCE",
    "STRUCTURAL",
    "OTHER",
  ]).default("OTHER"),
});

export type CreateMaintenanceTicketFormValues = z.infer<typeof createMaintenanceTicketSchema>;

export const updateMaintenanceTicketSchema = z.object({
  title: z.string().min(3).max(200).optional(),
  description: z.string().min(10).max(5000).optional(),
  priority: z.enum(["LOW", "NORMAL", "HIGH", "URGENT"]).optional(),
  assigned_user_id: uuid.optional().nullable(),
  notes: z.string().max(5000).optional().nullable(),
});

export type UpdateMaintenanceTicketFormValues = z.infer<typeof updateMaintenanceTicketSchema>;

export const closeMaintenanceTicketSchema = z.object({
  resolution: z.string().min(10, "Résolution requise (min 10 caractères)").max(5000),
  parts_used: z.array(z.object({
    stock_item_id: uuid,
    quantity: z.coerce.number().positive(),
  })).optional(),
});

export type CloseMaintenanceTicketFormValues = z.infer<typeof closeMaintenanceTicketSchema>;