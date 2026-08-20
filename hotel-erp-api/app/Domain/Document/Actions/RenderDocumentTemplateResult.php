<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

/**
 * Résultat du RenderDocumentTemplateAction.
 *
 * Le PDF est matérialisé sur disque local dans `path` ; le caller le
 * lit puis l'efface après l'avoir uploadé sur S3 (cf.
 * `DocumentStorageService::create()`). Le fichier est `application/pdf`
 * en sortie nominale, `text/plain` en fallback (Chromium absent).
 */
final readonly class RenderDocumentTemplateResult
{
    public function __construct(
        public string $path,
        public string $mimeType,
    ) {}
}
