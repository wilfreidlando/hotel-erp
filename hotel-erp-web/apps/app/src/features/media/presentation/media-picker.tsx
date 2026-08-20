"use client";

/**
 * Phase 1 — MediaPicker : sélection d'un média dans une galerie.
 *
 * Variante du `<MediaGallery>` qui retourne l'ID choisi via
 * `onSelect`. Utile pour les sélecteurs de photo principale, de logo,
 * de plan d'étage, etc.
 *
 * Pas de drag-and-drop — la sélection directe est plus rapide et plus
 * robuste pour un cas d'usage "je choisis UNE image".
 */

import * as React from "react";
import { Image as ImageIcon, Check } from "lucide-react";
import {
  Button,
  Spinner
} from "@/presentation/primitives";
import { useSubjectMedia } from "../hooks";
import type { MediaAttachment, UUID } from "@hotel-erp/domain-types";

interface MediaPickerProps {
  subjectType: string;
  subjectId: string;
  kind: string;
  /** ID actuellement sélectionné. */
  value?: UUID | null;
  onSelect: (media: MediaAttachment) => void;
  onClear?: () => void;
  /** État "empty" — affiché quand la galerie est vide. */
  emptyState?: React.ReactNode;
}

export function MediaPicker({
  subjectType,
  subjectId,
  kind,
  value,
  onSelect,
  onClear,
  emptyState,
}: MediaPickerProps) {
  const { data: items, isLoading } = useSubjectMedia({ subject_type: subjectType, subject_id: subjectId, kind });

  if (isLoading) {
    return (
      <div className="flex items-center gap-2 text-sm text-ink-500">
        <Spinner size={14} className="shrink-0" />
        Chargement…
      </div>
    );
  }

  if (!items || items.length === 0) {
    return (
      <div className="rounded-md border border-dashed border-ink-300 bg-canvas-subtle px-4 py-6 text-center text-sm text-ink-500">
        {emptyState ?? "Aucun média de ce type pour ce sujet."}
      </div>
    );
  }

  const sorted = [...items].sort((a, b) => a.display_order - b.display_order);

  return (
    <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
      {sorted.map((media) => (
        <button
          key={media.id}
          type="button"
          onClick={() => onSelect(media)}
          className={`group relative overflow-hidden rounded-md border transition-all ${
            value === media.id
              ? "border-gold-500 ring-2 ring-gold-500/30"
              : "border-ink-200 hover:border-ink-300"
          }`}
        >
          <div className="aspect-video w-full overflow-hidden bg-canvas-subtle">
            {media.mime_type.startsWith("image/") && media.url ? (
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
          {value === media.id && (
            <div className="absolute right-1.5 top-1.5 rounded-full bg-gold-500 p-1 text-onGold">
              <Check className="h-3 w-3" />
            </div>
          )}
          {media.is_primary && (
            <div className="absolute left-1.5 top-1.5 rounded-full bg-canvas px-1.5 py-0.5 text-[9px] font-semibold uppercase text-ink-700">
              ★
            </div>
          )}
        </button>
      ))}
      {value && onClear && (
        <div className="col-span-full flex justify-end">
          <Button variant="ghost" size="sm" onClick={onClear}>
            Désélectionner
          </Button>
        </div>
      )}
    </div>
  );
}