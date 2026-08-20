/**
 * Module des médias polymorphiques (Phase 1, Chantier 6).
 *
 * Voûte unique pour TOUTES les images de la plateforme :
 *  - M2 Room (photos + floor plans)
 *  - M3 RoomCategory (photos)
 *  - M34 Product (photos)
 *  - M16 Maintenance (evidence)
 *  - M39 Document (scans)
 *  - M1 Establishment (logos)
 *  - M4 User (avatars)
 *  - future modules
 *
 * Le `subject_type` est un FQCN libre (VARCHAR), le `kind` est un
 * VARCHAR libre. Pas d'enum. Chaque module producteur utilise la
 * paire (subject_type, kind) qui lui est propre.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  ListMediaArgs,
  MediaAttachment,
  MediaUrlResponse,
  UpdateMediaArgs,
  UploadMediaArgs,
  UUID,
} from "@hotel-erp/domain-types";

export class MediaClient {
  public constructor(private readonly http: HttpClient) {}

  /**
   * GET /establishment/media?subject_type=…&subject_id=…&kind=…
   */
  public async list(args: ListMediaArgs): Promise<MediaAttachment[]> {
    const envelope = await this.http.fetchJson<ApiResponse<MediaAttachment[]>>(
      "/establishment/media",
      {},
      { params: args as unknown as Record<string, unknown> },
    );
    return envelope.data;
  }

  /**
   * POST /establishment/media — multipart upload.
   */
  public async upload(input: UploadMediaArgs): Promise<MediaAttachment> {
    const form = new FormData();
    form.append("subject_type", input.subject_type);
    form.append("subject_id", input.subject_id);
    form.append("kind", input.kind);
    if (input.caption) form.append("caption", input.caption);
    if (input.is_primary != null) form.append("is_primary", String(input.is_primary));
    if (input.metadata) form.append("metadata", JSON.stringify(input.metadata));
    form.append("file", input.file);

    const envelope = await this.http.fetchFormData<ApiResponse<MediaAttachment>>(
      "/establishment/media",
      form,
    );
    return envelope.data;
  }

  /**
   * GET /establishment/media/{id}
   */
  public async get(id: UUID): Promise<MediaAttachment> {
    const envelope = await this.http.fetchJson<ApiResponse<MediaAttachment>>(
      `/establishment/media/${id}`,
    );
    return envelope.data;
  }

  /**
   * PATCH /establishment/media/{id}
   */
  public async update(id: UUID, input: UpdateMediaArgs): Promise<MediaAttachment> {
    const envelope = await this.http.fetchJson<ApiResponse<MediaAttachment>>(
      `/establishment/media/${id}`,
      {
        method: "PATCH",
        body: JSON.stringify(input),
      },
    );
    return envelope.data;
  }

  /**
   * DELETE /establishment/media/{id} — soft delete.
   */
  public async delete(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/media/${id}`, { method: "DELETE" });
  }

  /**
   * POST /establishment/media/{id}/reorder — déplace à la position `order`.
   */
  public async reorder(id: UUID, order: number): Promise<void> {
    await this.http.fetchJson<unknown>(`/establishment/media/${id}/reorder`, {
      method: "POST",
      body: JSON.stringify({ order }),
    });
  }

  /**
   * POST /establishment/media/{id}/anonymise — RGPD.
   */
  public async anonymise(id: UUID): Promise<MediaAttachment> {
    const envelope = await this.http.fetchJson<ApiResponse<MediaAttachment>>(
      `/establishment/media/${id}/anonymise`,
      {
        method: "POST",
      },
    );
    return envelope.data;
  }

  /**
   * GET /establishment/media/{id}/url — résout l'URL S3 (utile pour
   * rafraîchir après rotation de bucket).
   */
  public async url(id: UUID): Promise<MediaUrlResponse> {
    const envelope = await this.http.fetchJson<ApiResponse<MediaUrlResponse>>(
      `/establishment/media/${id}/url`,
    );
    return envelope.data;
  }
}