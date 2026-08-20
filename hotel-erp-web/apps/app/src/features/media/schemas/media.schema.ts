"use client";

/**
 * Phase 1 — Schema Zod pour l'upload de média polymorphe.
 *
 * Le `subjectType` est un FQCN ; le `kind` est une chaîne libre. La
 * validation applicative (Eloquent `booted`) vérifie côté serveur
 * que le subject_type est un `class_exists`. Côté client, on se
 * contente de valider la forme.
 */

import { z } from "zod";

const MAX_SIZE_MB = 50;

export const uploadMediaSchema = z.object({
  subject_type: z.string().min(3).max(255),
  subject_id: z.string().uuid(),
  kind: z.string().min(1).max(64),
  file: z
    .instanceof(File, { message: "Fichier requis" })
    .refine((f) => f.size <= MAX_SIZE_MB * 1024 * 1024, `Fichier trop volumineux (max ${MAX_SIZE_MB} Mo)`),
  caption: z.string().max(500).optional(),
  is_primary: z.boolean().optional(),
  metadata: z.record(z.unknown()).optional(),
});

export type UploadMediaFormValues = z.infer<typeof uploadMediaSchema>;