<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use Illuminate\Http\UploadedFile;

/**
 * Input du StoreDocumentAction.
 *
 * `file` est obligatoire ; les autres champs sont validés en
 * amont par un FormRequest dédié. Le `terminalId` peut être null
 * (action back-office depuis un poste non enrôlé).
 */
final readonly class StoreDocumentInput
{
    public function __construct(
        public string $establishmentId,
        public DocumentCategoryCode $categoryCode,
        public OwnerEntityType $ownerType,
        public string $ownerId,
        public string $title,
        public UploadedFile $file,
        public string $actorId,
        public ?string $terminalId = null,
    ) {}
}
