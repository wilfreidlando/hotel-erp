<?php

declare(strict_types=1);

namespace App\Domain\Media\Actions\Inputs;

/**
 * Input de PATCH /establishment/media/{id} — édition d'un attachement.
 *
 * Limité aux champs éditables : caption, is_primary, metadata.
 * Le blob lui-même (storage_key, checksum, mime_type, size_bytes)
 * est append-only — édition = nouveau média + supersede de l'ancien.
 */
final readonly class UpdateMediaInput
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public string $mediaId,
        public ?string $caption = null,
        public ?bool $isPrimary = null,
        public ?array $metadata = null,
    ) {}
}
