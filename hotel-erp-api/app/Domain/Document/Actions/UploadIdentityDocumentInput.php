<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Enums\OwnerEntityType;
use Illuminate\Http\UploadedFile;

/**
 * Input du UploadIdentityDocumentAction.
 *
 * `ownerId` est l'UUID de l'entité à laquelle la pièce est rattachée —
 * par défaut `OwnerEntityType::GUEST` (pièce d'identité d'un client
 * hébergé). Pour la pièce d'un accompagnant, on passe le `stay_id`
 * avec `OwnerEntityType::STAY`.
 */
final readonly class UploadIdentityDocumentInput
{
    public function __construct(
        public string $establishmentId,
        public OwnerEntityType $ownerType,
        public string $ownerId,
        public string $title,
        public UploadedFile $file,
        public string $actorId,
        public ?string $terminalId = null,
    ) {}
}
