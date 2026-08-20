<?php

declare(strict_types=1);

namespace App\Domain\Document\Exceptions;

use RuntimeException;

/**
 * Levée quand l'intégrité d'un blob est compromise : checksum calculé à
 * la lecture différent du checksum stocké en base.
 *
 * Indique soit une corruption S3 silencieuse (rare), soit une altération
 * hors API. L'alerte est traitée par l'observabilité — l'opération de
 * download échoue et un `audit_log` est écrit.
 */
final class DocumentIntegrityException extends RuntimeException
{
    public static function mismatch(string $documentVersionId, string $expected, string $actual): self
    {
        return new self(
            sprintf(
                'Intégrité compromise pour document_version %s (attendu %s, obtenu %s).',
                $documentVersionId,
                $expected,
                $actual,
            ),
        );
    }
}
