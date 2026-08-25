"use client";

/**
 * Stock item images — uploader + gallery.
 *
 * Reuses the generic media uploader + gallery (Phase 1, see
 * features/media). The wrapper is mostly there to fix the
 * subject_type / kind and to scope the action buttons to the
 * `StockItem` model.
 *
 * The primary image is the one shown in the catalogue, on the POS, and
 * on guest-facing documents. Operators can promote any photo as
 * primary; the previous one is automatically demoted.
 */

import * as React from "react";
import { ImagePlus } from "lucide-react";
import {
  Button, Card, CardContent, CardHeader, CardTitle, CardDescription,
} from "@/presentation/primitives";
import { MediaUploader } from "@/features/media/presentation/media-uploader";
import { MediaGallery } from "@/features/media/presentation/media-gallery";
import type { UUID } from "@hotel-erp/domain-types";

const SUBJECT_TYPE = "App\\Domain\\Inventory\\Models\\StockItem";
const PHOTO_KIND = "photo";

interface StockItemImagesProps {
  itemId: UUID;
}

export function StockItemImages({ itemId }: StockItemImagesProps) {
  const [open, setOpen] = React.useState(false);

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center justify-between">
          <div>
            <CardTitle>Photos</CardTitle>
            <CardDescription>
              Jusqu'à 10 photos par article. La photo principale s'affiche
              dans le catalogue, sur le POS et sur les documents clients.
            </CardDescription>
          </div>
          <Button onClick={() => setOpen(true)}>
            <ImagePlus className="mr-2 h-4 w-4" />
            Ajouter une photo
          </Button>
        </div>
      </CardHeader>
      <CardContent>
        <MediaGallery
          subjectType={SUBJECT_TYPE}
          subjectId={itemId}
          kind={PHOTO_KIND}
          emptyState={
            <div className="rounded-md border border-dashed border-ink-300 bg-canvas-subtle px-4 py-6 text-center text-sm text-ink-500">
              Aucune photo. Cliquez sur "Ajouter une photo" pour commencer.
            </div>
          }
        />
      </CardContent>
      <MediaUploader
        open={open}
        onClose={() => setOpen(false)}
        subjectType={SUBJECT_TYPE}
        subjectId={itemId}
        kind={PHOTO_KIND}
        allowPrimary
        defaultCaption="Photo de l'article"
      />
    </Card>
  );
}