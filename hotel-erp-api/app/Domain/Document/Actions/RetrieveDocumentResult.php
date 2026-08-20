<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentVersion;

final readonly class RetrieveDocumentResult
{
    public function __construct(
        public string $url,
        public DocumentVersion $version,
        public Document $document,
    ) {}
}
