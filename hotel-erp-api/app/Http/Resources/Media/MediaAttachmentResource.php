<?php

declare(strict_types=1);

namespace App\Http\Resources\Media;

use App\Domain\Media\Models\MediaAttachment;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * M39 + tous modules — Sérialisation JSON du média polymorphe.
 *
 * Champs exposés :
 *  - Identité : id, subject_type, subject_id, kind
 *  - Stockage : storage_key (interne), url (résolu par le service)
 *  - Intégrité : checksum_sha256, mime_type, size_bytes, width, height
 *  - Présentation : caption, display_order, is_primary, metadata
 *  - Cycle : created_at, created_by, anonymised_at, deleted_at
 *
 * `subject_type` est exposé tel quel (FQCN) — le client decide de
 * l'interprétation. Pas de transformation, pas de masquage.
 */
final class MediaAttachmentResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var MediaAttachment $media */
        $media = $this->resource;

        return [
            'id' => $media->id,
            'establishment_id' => $media->establishment_id,
            'subject_type' => $media->subject_type,
            'subject_id' => $media->subject_id,
            'kind' => $media->kind,
            'url' => $media->storage_key ? route('media.show', ['id' => $media->id], false) : null,
            'checksum_sha256' => $media->checksum_sha256,
            'mime_type' => $media->mime_type,
            'size_bytes' => $media->size_bytes,
            'width' => $media->width,
            'height' => $media->height,
            'caption' => $media->caption,
            'display_order' => $media->display_order,
            'is_primary' => $media->is_primary,
            'metadata' => $media->metadata,
            'is_anonymised' => $media->isAnonymised(),
            'is_deleted' => $media->isDeleted(),
            'created_by' => $media->created_by,
            'created_at' => $media->created_at?->toIso8601String(),
        ];
    }
}
