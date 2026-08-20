import { z } from "zod";

const uuid = z.string().uuid();

export const createMaintenanceTicketSchema = z.object({
  // Aligné avec la FormRequest backend
  // (`OpenMaintenanceTicketRequest::rules()`) : `room_id` est
  // requis côté backend. On l'impose aussi côté front pour que
  // l'utilisateur voie l'erreur immédiatement (auparavant, soumission
  // silencieuse si chambre non sélectionnée — bug UX).
  room_id: uuid,
  // Aligné avec `max:128` côté backend (le front autorisait 200,
  // ce qui produisait un 422 silencieux).
  title: z.string().min(3, "Titre requis (min 3 caractères)").max(128),
  // Aligné avec `min:5, max:2000` côté backend (le front imposait
  // 10..5000 — mismatch qui produisait un 422 silencieux si
  // l'utilisateur saisissait entre 5 et 10 caractères de description).
  description: z.string().min(5, "Description requise (min 5 caractères)").max(2000),
  priority: z.enum(["LOW", "NORMAL", "HIGH", "URGENT"]).default("NORMAL"),
  // Chantier 16 — Vague 2 (M16-3 / M2-14) : la criticité est posée
  // à la création du ticket. Elle n'est PAS une catégorie — c'est
  // un drapeau orthogonal à la priorité (une panne peut être
  // URGENT sans être critique — ex. « client se plaint du bruit »,
  // et une panne peut être LOW mais critique — ex. « petit
  // dégât des eaux derrière la douche, client parti, mais
  // infiltration dans la chambre du dessous »). Le couplage
  // critique↔blocage est posé côté Action serveur.
  is_critical: z.boolean().default(false),
  // Chantier 5, Lot 5 — le blocage d'une chambre pour maintenance
  // exige une date de retour prévisionnelle (Vol.1 §Module 2,
  // `OpenMaintenanceTicketRequest::rules()` : `required_if:is_critical,true`).
  // Sans ce champ, cocher « panne critique » produisait un 422 que
  // l'opérateur ne pouvait jamais résoudre (le formulaire ne
  // proposait aucun moyen de le renseigner).
  expected_return_date: z.string().optional(),
  // Le backend accepte `string, max:64` (libre). On aligne le
  // front sur cette flexibilité (l'opérateur peut saisir une
  // catégorie personnalisée non listée).
  category: z.string().max(64).default("OTHER"),
}).refine(
  (data) => !data.is_critical || !!data.expected_return_date,
  {
    message: "Date de retour prévisionnelle requise pour une panne critique",
    path: ["expected_return_date"],
  },
);

export type CreateMaintenanceTicketFormValues = z.infer<typeof createMaintenanceTicketSchema>;

export const updateMaintenanceTicketSchema = z.object({
  title: z.string().min(3).max(128).optional(),
  description: z.string().min(5).max(2000).optional(),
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