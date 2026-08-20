/**
 * Module 39 — Stockage documentaire.
 *
 * M39 stocke les **documents importés par les utilisateurs** (pièce
 * d'identité scannée, photo d'incident, contrat signé, bon de commande
 * reçu, document RH scanné). Les **documents générés** (PDF de
 * facture, fiche de police) sont rendus à la volée par le moteur de
 * templates M6, jamais stockés.
 *
 * Cf. docs/01-metier/modules/M39-gestion-documentaire.md §1 pour la
 * distinction imported/generated, et §6 pour les liaisons par
 * module producteur.
 */

import type { ISODateString, UUID } from "./common";

/**
 * Catégories documentaires (M39) — enum fermé aligné sur le backend
 * `App\Domain\Document\Enums\DocumentCategoryCode`.
 *
 * Une catégorie est ouverte par le module consommateur qui en a
 * besoin. Aujourd'hui : M14 (identity_document), M33 (supplier_invoice).
 * D'autres seront ajoutées au fil de l'engagement de M13, M16, M35.
 */
export type DocumentCategoryCode =
  | "identity_document"
  | "supplier_invoice";

/**
 * Type d'entité à laquelle un document est rattaché. Enum fermé aligné
 * sur `OwnerEntityType` côté backend.
 */
export type OwnerEntityType =
  | "guest"
  | "stay"
  | "invoice"
  | "employee"
  | "vendor"
  | "contract"
  | "establishment";

/**
 * Statut d'un document. ACTIVE = utilisable, ARCHIVED = conservé mais
 * non utilisé au quotidien. Aucune suppression — cf. D-068.
 */
export type DocumentStatus = "active" | "archived";

/**
 * Action journalisée dans `document_access_logs` (M39-11).
 * Vue / download / anonymisation / signature / dépose.
 */
export type DocumentAccessAction =
  | "viewed"
  | "downloaded"
  | "anonymised"
  | "signed"
  | "stored"
  | "anonymised_already";

export interface Document {
  id: UUID;
  establishment_id: UUID;
  category_id: UUID;
  owner_type: OwnerEntityType;
  owner_id: UUID;
  title: string;
  status: DocumentStatus;
  current_version_id: UUID | null;
  is_anonymised: boolean;
  anonymised_at: ISODateString | null;
  anonymisation_reason: string | null;
}

export interface DocumentVersion {
  id: UUID;
  document_id: UUID;
  version_number: number;
  storage_key: string;
  checksum_sha256: string;
  mime_type: string;
  size_bytes: number;
  is_encrypted: boolean;
  is_anonymised: boolean;
  created_at: ISODateString;
}

/**
 * Catégorie documentaire — déclarée par établissement, paramétrable.
 *
 * `is_anonymisable` est le verrou RGPD : false pour les catégories
 * soumises à une obligation légale de conservation (factures
 * comptables, litiges en cours).
 */
export interface DocumentCategory {
  id: UUID;
  establishment_id: UUID;
  code: DocumentCategoryCode;
  label_fr: string;
  label_en: string;
  retention_days: number | null;
  is_anonymisable: boolean;
  requires_signature: boolean;
  contains_pii: boolean;
}

/**
 * Réponse unifiée du `RetrieveDocumentAction` — l'URL S3 stable et
 * les références aux ressources. Cf. ADR-0051 §3.4 : pas d'URL
 * signée, pas d'expiration ; le contrôle d'accès est exercé à
 * l'API.
 */
export interface RetrieveDocumentResponse {
  url: string;
  document: Document;
  version: DocumentVersion;
}

/**
 * Quota de stockage d'un établissement — informatif, jamais bloquant
 * (décision porteur produit 19 août 2026). La création d'un
 * document n'est jamais refusée sur la base de cette valeur.
 */
export interface StorageQuota {
  establishment_id: UUID;
  document_count: number;
  version_count: number;
  total_bytes: number;
  /** Décomposition par catégorie : { code, label, document_count, bytes } */
  by_category: ReadonlyArray<{
    code: DocumentCategoryCode;
    label: string;
    document_count: number;
    bytes: number;
  }>;
}