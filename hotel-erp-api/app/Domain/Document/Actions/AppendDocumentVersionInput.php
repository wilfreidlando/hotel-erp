<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use Illuminate\Http\UploadedFile;

/**
 * Input du AppendDocumentVersionAction.
 *
 * `reason` est obligatoire pour la traçabilité d'une correction (M39-11).
 */
final readonly class AppendDocumentVersionInput
{
    public function __construct(
        public string $documentId,
        public UploadedFile $file,
        public string $actorId,
        public string $reason,
        public ?string $terminalId = null,
    ) {}
}
