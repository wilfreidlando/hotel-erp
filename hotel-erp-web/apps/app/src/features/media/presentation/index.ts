"use client";

/**
 * Phase 1 — Barrel de la feature media.
 *
 * Les composants `<MediaUploader>`, `<MediaGallery>`, `<MediaPicker>`
 * sont les trois primitives d'usage. Toutes les pages qui ont besoin
 * d'attacher une image à un subject les utilisent.
 */

export { MediaUploader } from "./media-uploader";
export { MediaGallery } from "./media-gallery";
export { MediaPicker } from "./media-picker";
export {
  useSubjectMedia,
  useUploadMedia,
  useDeleteMedia,
  useReorderMedia,
  useAnonymiseMedia,
  mediaQueryKeys,
} from "../hooks";