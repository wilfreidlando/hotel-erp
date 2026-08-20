/**
 * Module 39 — Schemas Zod pour les documents.
 *
 * Côté front, on valide en deux temps :
 *  1. Zod pour la forme (champs requis, longueur du motif, format
 *     UUID) — immédiat, sans appel réseau.
 *  2. Le backend revalide (FormRequest Laravel) — toujours source
 *     de vérité.
 *
 * Le motif d'anonymisation et le motif de consultation sensible sont
 * des contraintes métier (M39-11) : longueur minimum 3 caractères,
 * maximum 500 (aligné sur la colonne DB).
 */

import { z } from "zod";

const reasonSchema = z
  .string()
  .min(3, "Motif requis (minimum 3 caractères)")
  .max(500, "Motif trop long (max 500 caractères)");

const ownerTypeSchema = z.enum([
  "guest",
  "stay",
  "invoice",
  "employee",
  "vendor",
  "contract",
  "establishment",
]);

const categoryCodeSchema = z.enum(["identity_document", "supplier_invoice"]);

export const uploadIdentityDocumentSchema = z.object({
  establishment_id: z.string().uuid(),
  owner_type: ownerTypeSchema,
  owner_id: z.string().uuid(),
  title: z.string().min(1, "Titre requis").max(255),
  file: z
    .instanceof(File, { message: "Fichier requis" })
    .refine((f) => f.size <= 10 * 1024 * 1024, "Fichier trop volumineux (max 10 Mo)")
    .refine(
      (f) => /^(image\/(jpeg|png|webp)|application\/pdf)$/.test(f.type),
      "Type de fichier non supporté (JPEG, PNG, WebP, PDF)",
    ),
});

export type UploadIdentityDocumentFormValues = z.infer<typeof uploadIdentityDocumentSchema>;

export const uploadSupplierInvoiceSchema = z.object({
  establishment_id: z.string().uuid(),
  owner_type: z.literal("vendor"),
  owner_id: z.string().uuid(),
  title: z.string().min(1, "Titre requis").max(255),
  file: z
    .instanceof(File, { message: "Fichier requis" })
    .refine((f) => f.size <= 10 * 1024 * 1024, "Fichier trop volumineux (max 10 Mo)")
    .refine((f) => f.type === "application/pdf", "PDF requis pour la facture fournisseur"),
});

export type UploadSupplierInvoiceFormValues = z.infer<typeof uploadSupplierInvoiceSchema>;

export const viewIdentityDocumentSchema = z.object({
  document_id: z.string().uuid(),
  version_id: z.string().uuid().optional(),
  action: z.enum(["view", "download"]),
  reason: reasonSchema,
});

export type ViewIdentityDocumentFormValues = z.infer<typeof viewIdentityDocumentSchema>;

export const anonymiseDocumentSchema = z.object({
  document_id: z.string().uuid(),
  reason: reasonSchema,
});

export type AnonymiseDocumentFormValues = z.infer<typeof anonymiseDocumentSchema>;

export const appendVersionSchema = z.object({
  document_id: z.string().uuid(),
  reason: reasonSchema,
  file: z
    .instanceof(File, { message: "Fichier requis" })
    .refine((f) => f.size <= 10 * 1024 * 1024, "Fichier trop volumineux (max 10 Mo)"),
});

export type AppendVersionFormValues = z.infer<typeof appendVersionSchema>;