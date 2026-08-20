<?php

declare(strict_types=1);

namespace App\Domain\Media\Actions\Inputs;

use Illuminate\Http\UploadedFile;

/**
 * Input du POST /establishment/media — dépose d'un média.
 *
 * `metadata` est optionnel et libre (JSONB). Chaque client
 * (RoomCategory, Room, Product, …) peut y loger ses spécificités
 * (x/y/rotation pour un plan, dimensions pour un hero, etc.).
 */
final readonly class AttachMediaInput
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $subjectType,
        public string $subjectId,
        public string $kind,
        public UploadedFile $file,
        public string $actorId,
        public ?string $caption = null,
        public bool $isPrimary = false,
        public array $metadata = [],
    ) {}
}
