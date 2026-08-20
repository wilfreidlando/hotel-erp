<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

final readonly class RetrieveDocumentInput
{
    public function __construct(
        public string $documentId,
        public string $versionId,
        public string $actorId,
        public RetrieveDocumentActionType $action = RetrieveDocumentActionType::VIEW,
        public ?string $reason = null,
        public ?string $terminalId = null,
    ) {}
}
