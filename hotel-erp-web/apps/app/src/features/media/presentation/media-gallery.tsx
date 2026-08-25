"use client";

/**
 * Phase 1 — MediaGallery : affiche les médias d'un subject avec
 * actions inline (réordonner, définir primary, supprimer, anonymiser).
 *
 * La galerie est triée par `display_order` ASC puis `created_at` DESC.
 * Le badge "Principale" sur l'image marquée `is_primary = true`.
 *
 * Permissions : aucune permission dédiée côté front. Le média est
 * une sous-ressource de l'entité parente — l'opérateur qui peut
 * muter l'entité parente peut muter ses médias. L'API accepte les
 * écritures pour tout utilisateur authentifié dans le périmètre
 * établissement ; le journal d'audit trace les actions sensibles.
 *
 * Pas de drag-and-drop ici (volontairement simple — peut être ajouté
 * via une lib comme dnd-kit sans modifier le service).
 */

import * as React from "react";
import { Image as ImageIcon, Star, Trash2, EyeOff, ChevronUp, ChevronDown } from "lucide-react";
import {
  Button,
  Spinner
} from "@/presentation/primitives";
import {
  useDeleteMedia,
  useReorderMedia,
  useAnonymiseMedia,
  useUploadMedia,
} from "../hooks";
import { MediaUploader } from "./media-uploader";
import type { MediaAttachment, UUID } from "@hotel-erp/domain-types";

interface MediaGalleryProps {
  subjectType: string;
  subjectId: string;
  kind: string;
  items?: MediaAttachment[] | undefined;
  isLoading?: boolean;
  /** État "empty" affiché quand la galerie est vide. */
  emptyState?: React.ReactNode;
  /** URL de fallback quand le média n'est pas affichable (PDF, etc.). */
  renderItem?: (media: MediaAttachment) => React.ReactNode;
}

export function MediaGallery({
  subjectType,
  subjectId,
  kind,
  items,
  isLoading,
  emptyState,
  renderItem,
}: MediaGalleryProps) {
  // Aucune permission dédiée côté front : le média est une
  // sous-ressource de l'entité parente. L'API accepte toutes les
  // écritures pour les utilisateurs authentifiés dans le périmètre
  // établissement. Le journal d'audit trace les actions sensibles.
  const reorder = useReorderMedia();
  const del = useDeleteMedia();
  const anon = useAnonymiseMedia();
  const upload = useUploadMedia();
  const [uploaderOpen, setUploaderOpen] = React.useState(false);

  if (isLoading) {
    return (
      <div className="flex items-center gap-2 text-sm text-ink-500">
        <Spinner size={14} className="shrink-0" />
        Chargement des médias…
      </div>
    );
  }

  if (!items || items.length === 0) {
    return (
      <div className="flex items-center justify-between rounded-md border border-dashed border-ink-300 bg-canvas-subtle px-4 py-6">
        {emptyState ?? (
          <div className="text-sm text-ink-600">
            Aucun média de type <strong>{kind}</strong>.
          </div>
        )}
        {true && (
          <Button
            variant="outline"
            size="sm"
            leftIcon={<ImageIcon className="h-4 w-4" />}
            onClick={() => setUploaderOpen(true)}
          >
            Ajouter
          </Button>
        )}
      </div>
    );
  }

  const sorted = [...items].sort((a, b) => a.display_order - b.display_order);

  const onMove = (media: MediaAttachment, direction: -1 | 1) => {
    const idx = sorted.findIndex((m) => m.id === media.id);
    const target = idx + direction;
    if (target < 0 || target >= sorted.length) return;
    const newOrder = (sorted[target]?.display_order ?? 0) + (direction > 0 ? 1 : -1);
    reorder.mutate({ id: media.id, order: newOrder, subjectType, subjectId, kind });
  };

  const onSetPrimary = async (media: MediaAttachment) => {
    // Re-upload sans fichier pour basculer is_primary via update.
    await upload.mutateAsync({
      subject_type: media.subject_type,
      subject_id: media.subject_id,
      kind: media.kind,
      file: new File([new Blob([])], "primary.dat"),
      is_primary: true,
    });
  };

  return (
    <div className="space-y-3">
      <div className="flex items-center justify-between">
        <div className="text-xs uppercase tracking-wider text-ink-500">
          {sorted.length} média{sorted.length > 1 ? "s" : ""} — {kind}
        </div>
        {true && (
          <Button
            variant="outline"
            size="sm"
            leftIcon={<ImageIcon className="h-4 w-4" />}
            onClick={() => setUploaderOpen(true)}
          >
            Ajouter
          </Button>
        )}
      </div>

      <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
        {sorted.map((media, idx) => (
          <li
            key={media.id}
            className="group relative overflow-hidden rounded-md border border-ink-200 bg-canvas"
          >
            {/* Aperçu */}
            <div className="aspect-video w-full overflow-hidden bg-canvas-subtle">
              {renderItem ? (
                renderItem(media)
              ) : media.mime_type.startsWith("image/") && media.url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={media.url}
                  alt={media.caption ?? ""}
                  className="h-full w-full object-cover"
                />
              ) : (
                <div className="flex h-full w-full items-center justify-center text-ink-400">
                  <ImageIcon className="h-8 w-8" />
                </div>
              )}
            </div>

            {/* Badge primary */}
            {media.is_primary && (
              <div className="absolute left-1.5 top-1.5 rounded-full bg-gold-500 px-2 py-0.5 text-[10px] font-semibold uppercase text-onGold">
                <Star className="mr-0.5 inline h-2.5 w-2.5" />
                Principale
              </div>
            )}

            {/* Légende + actions */}
            <div className="px-2 py-1.5">
              <p className="line-clamp-1 text-xs text-ink-700">
                {media.caption ?? media.mime_type}
              </p>
              <div className="mt-1.5 flex items-center justify-between">
                <div className="flex gap-0.5">
                  {true && idx > 0 && (
                    <button
                      type="button"
                      onClick={() => onMove(media, -1)}
                      className="rounded p-1 text-ink-500 hover:bg-ink-100 hover:text-ink-900"
                      title="Monter"
                    >
                      <ChevronUp className="h-3.5 w-3.5" />
                    </button>
                  )}
                  {true && idx < sorted.length - 1 && (
                    <button
                      type="button"
                      onClick={() => onMove(media, 1)}
                      className="rounded p-1 text-ink-500 hover:bg-ink-100 hover:text-ink-900"
                      title="Descendre"
                    >
                      <ChevronDown className="h-3.5 w-3.5" />
                    </button>
                  )}
                </div>
                <div className="flex gap-1">
                  {true && !media.is_primary && (
                    <button
                      type="button"
                      onClick={() => onSetPrimary(media)}
                      className="rounded p-1 text-ink-500 hover:bg-ink-100 hover:text-ink-900"
                      title="Définir comme principale"
                    >
                      <Star className="h-3.5 w-3.5" />
                    </button>
                  )}
                  {!media.is_anonymised && (
                    <>
                      <button
                        type="button"
                        onClick={() =>
                          anon.mutate({
                            id: media.id,
                            subjectType,
                            subjectId,
                            kind,
                          })
                        }
                        className="rounded p-1 text-ink-500 hover:bg-amber-50 hover:text-amber-700"
                        title="Anonymiser (RGPD)"
                      >
                        <EyeOff className="h-3.5 w-3.5" />
                      </button>
                      <button
                        type="button"
                        onClick={() =>
                          del.mutate({ id: media.id, subjectType, subjectId, kind })
                        }
                        className="rounded p-1 text-ink-500 hover:bg-ruby-50 hover:text-ruby-700"
                        title="Supprimer"
                      >
                        <Trash2 className="h-3.5 w-3.5" />
                      </button>
                    </>
                  )}
                </div>
              </div>
            </div>
          </li>
        ))}
      </ul>

      {uploaderOpen && (
        <MediaUploader
          open={uploaderOpen}
          onClose={() => setUploaderOpen(false)}
          subjectType={subjectType}
          subjectId={subjectId}
          kind={kind}
          onUploaded={() => setUploaderOpen(false)}
        />
      )}
    </div>
  );
}