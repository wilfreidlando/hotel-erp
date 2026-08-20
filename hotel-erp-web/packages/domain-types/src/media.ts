/**
 * Phase 1 — Domain types du média polymorphe.
 *
 * Le `subject_type` est un FQCN PHP en VARCHAR — aucun enum. Le `kind`
 * est un VARCHAR libre. Côté front, ces champs sont consommés tels
 * quels et permettent à chaque module de définir ses propres usages
 * sans dépendance avec le domaine central.
 *
 * Le câble URL S3 est résolu par le backend (route `media.url`)
 * — pas d'URL signée côté client (cf. ADR-0051 §3.4).
 */

import type { ISODateString, UUID } from "./common";

/**
 * Le média polymorphe attaché à toute entité de la plateforme.
 *
 * `subject_type` examples : "App\\Domain\\Room\\Models\\Room",
 * "App\\Domain\\RoomCategory\\Models\\RoomCategory". Le front n'a
 * aucune logique de parsing — il passe la valeur au backend.
 *
 * `kind` examples : "photo", "plan", "gallery", "evidence",
 * "document_scan", "logo", "avatar". Libre.
 */
export interface MediaAttachment {
  id: UUID;
  establishment_id: UUID;
  /** FQCN du modèle propriétaire. */
  subject_type: string;
  subject_id: UUID;
  /** Catégorie d'usage (libre, à définir par le module consommateur). */
  kind: string;
  /** URL S3 stable (sans signature, ADR-0051 §3.4). */
  url: string | null;
  checksum_sha256: string;
  mime_type: string;
  size_bytes: number;
  width: number | null;
  height: number | null;
  caption: string | null;
  display_order: number;
  is_primary: boolean;
  /** Métadonnées spécifiques par usage (x/y/rotation pour plan, etc.). */
  metadata: Record<string, unknown> | null;
  is_anonymised: boolean;
  is_deleted: boolean;
  created_by: UUID;
  created_at: ISODateString | null;
}

/**
 * Arguments du GET /establishment/media?subject_type=…&subject_id=…&kind=…
 */
export interface ListMediaArgs {
  subject_type: string;
  subject_id: UUID;
  kind?: string;
  include_dead?: boolean;
}

/**
 * Payload du POST /establishment/media (multipart).
 */
export interface UploadMediaArgs {
  subject_type: string;
  subject_id: UUID;
  kind: string;
  file: File | Blob;
  caption?: string;
  is_primary?: boolean;
  metadata?: Record<string, unknown>;
}

/**
 * Payload du PATCH /establishment/media/{id}.
 */
export interface UpdateMediaArgs {
  caption?: string;
  is_primary?: boolean;
  metadata?: Record<string, unknown>;
}

/**
 * Réponse du GET /establishment/media/{id}/url — URL S3 résolue.
 */
export interface MediaUrlResponse {
  id: UUID;
  url: string;
}