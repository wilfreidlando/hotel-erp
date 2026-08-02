import { z } from "zod";

const uuid = z.string().uuid();

export const createGuestSchema = z.object({
  first_name: z.string().min(1, "Prénom requis").max(64),
  last_name: z.string().min(1, "Nom requis").max(64),
  email: z.string().email("Email invalide").max(200).optional().nullable().or(z.literal("")),
  phone: z.string().max(40).optional().nullable(),
  locale: z.string().max(8).optional().nullable(),
  country_code: z.string().length(2, "Code pays ISO 3166-1 alpha-2").optional().nullable(),
  vip: z.boolean().default(false),
  notes: z.string().max(2000).optional().nullable(),
  blacklisted: z.boolean().default(false),
  blacklist_reason: z.string().max(500).optional().nullable(),
});

export type CreateGuestFormValues = z.infer<typeof createGuestSchema>;

export const updateGuestSchema = createGuestSchema.partial();

export type UpdateGuestFormValues = z.infer<typeof updateGuestSchema>;

export const addPreferenceSchema = z.object({
  category: z.enum([
    "ROOM",
    "FOOD",
    "BEVERAGE",
    "PILLOW",
    "TEMPERATURE",
    "COMMUNICATION",
    "ACCESSIBILITY",
    "OTHER",
  ]),
  key: z.string().min(1).max(64),
  value: z.string().min(1).max(500),
  confidence_score: z.coerce.number().min(0).max(1).default(1),
});

export type AddPreferenceFormValues = z.infer<typeof addPreferenceSchema>;