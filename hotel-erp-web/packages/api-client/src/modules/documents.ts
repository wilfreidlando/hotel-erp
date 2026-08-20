/**
 * Module 39 — Stockage documentaire client.
 *
 * Voûte des documents importés par les utilisateurs (pièce d'identité,
 * photo d'incident, contrat signé, bon de commande reçu, document
 * RH scanné). Cf. ADR-0051 et `docs/01-metier/modules/M39-gestion-documentaire.md`.
 *
 * Les **PDF générés** (facture, fiche de police) ne sont pas
 * téléchargés depuis M39 — ils sont rendus à la volée par le moteur
 * de templates M6, jamais persistés.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  Document,
  DocumentCategoryCode,
  OwnerEntityType,
  RetrieveDocumentResponse,
  StorageQuota,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Input du POST /establishment/documents — dépose d'un document.
 * Le `file` est un `File` ou `Blob` natif du browser (multipart).
 */
export interface UploadDocumentInput {
  establishment_id: UUID;
  category_code: DocumentCategoryCode;
  owner_type: OwnerEntityType;
  owner_id: UUID;
  title: string;
  file: File | Blob;
  /** Nom de fichier optionnel (sinon déduit du `File`). */
  filename?: string;
  /** MIME optionnel (sinon déduit du `File`). */
  mime_type?: string;
}

export interface ViewDocumentInput {
  document_id: UUID;
  version_id?: UUID;
  action: "view" | "download";
  /** Motif obligatoire pour les consultations sensibles (M39-11). */
  reason?: string;
}

export interface AppendVersionInput {
  document_id: UUID;
  file: File | Blob;
  reason: string;
  filename?: string;
  mime_type?: string;
}

export interface AnonymiseInput {
  document_id: UUID;
  reason: string;
}

export class DocumentsClient {
  public constructor(private readonly http: HttpClient) {}

  /**
   * Dépose un nouveau document. Envoie en multipart.
   */
  public async upload(input: UploadDocumentInput): Promise<Document> {
    const form = new FormData();
    form.append("category_code", input.category_code);
    form.append("owner_type", input.owner_type);
    form.append("owner_id", input.owner_id);
    form.append("title", input.title);
    if (input.filename) form.append("filename", input.filename);
    if (input.mime_type) form.append("mime_type", input.mime_type);
    form.append("file", input.file, input.filename ?? "document");

    const res = await this.http.fetchFormData<ApiResponse<Document>>(
      "/establishment/documents",
      form,
      { params: { establishment_id: input.establishment_id } },
    );
    return res.data;
  }

  /**
   * Récupère l'URL stable d'une version + métadonnées. Le contrôle
   * de permission (`document.read` ou `document.view-sensitive`) est
   * exercé côté backend.
   */
  public async view(input: ViewDocumentInput): Promise<RetrieveDocumentResponse> {
    const envelope = await this.http.fetchJson<ApiResponse<RetrieveDocumentResponse>>(
      `/establishment/documents/${input.document_id}`,
      {
        method: "GET",
      },
      {
        params: {
          version_id: input.version_id,
          action: input.action,
          reason: input.reason,
        },
      },
    );
    return envelope.data;
  }

  /**
   * Ajoute une nouvelle version (M39-10 — append-only).
   */
  public async appendVersion(input: AppendVersionInput): Promise<Document> {
    const form = new FormData();
    form.append("reason", input.reason);
    if (input.filename) form.append("filename", input.filename);
    if (input.mime_type) form.append("mime_type", input.mime_type);
    form.append("file", input.file, input.filename ?? "document");

    const res = await this.http.fetchFormData<ApiResponse<Document>>(
      `/establishment/documents/${input.document_id}/versions`,
      form,
    );
    return res.data;
  }

  /**
   * Anonymisation RGPD (M39-9, M4-25). Le `reason` est obligatoire.
   */
  public async anonymise(input: AnonymiseInput): Promise<Document> {
    const envelope = await this.http.fetchJson<ApiResponse<Document>>(
      `/establishment/documents/${input.document_id}/anonymise`,
      {
        method: "POST",
        body: JSON.stringify({ reason: input.reason }),
      },
    );
    return envelope.data;
  }

  /**
   * Quota de stockage de l'établissement (informatif, jamais bloquant).
   */
  public async quota(establishmentId: UUID): Promise<StorageQuota> {
    const envelope = await this.http.fetchJson<ApiResponse<StorageQuota>>(
      "/establishment/documents/quota",
      {},
      { params: { establishment_id: establishmentId } },
    );
    return envelope.data;
  }
}