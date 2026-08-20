<?php

declare(strict_types=1);

namespace App\Domain\Document\Exceptions;

use RuntimeException;

/**
 * Levée quand une tentative de modifier ou supprimer une `document_version`
 * est interceptée par le REVOKE/Trigger (ADR-0054).
 *
 * Le code HTTP équivalent est 409 Conflict — la version est immuable par
 * construction. Pour corriger un document, le code métier doit créer une
 * nouvelle version (cf. `AppendDocumentVersionAction`).
 */
final class DocumentVersionImmutableException extends RuntimeException
{
    public static function forOperation(string $operation): self
    {
        return new self(sprintf(
            'document_versions est append-only (opération %s) — créez une nouvelle version.',
            $operation,
        ));
    }
}
