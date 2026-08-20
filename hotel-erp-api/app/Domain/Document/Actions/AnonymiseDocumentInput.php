<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use RuntimeException;

/**
 * Input du AnonymiseDocumentAction.
 *
 * `reason` est **obligatoire** (M4-25, M4-28 — toute suppression ou
 * anonymisation de donnée client est tracée avec un motif). Limite à
 * 500 caractères, conformément à la taille de la colonne.
 */
final class AnonymiseDocumentInput
{
    private const REASON_MAX_LENGTH = 500;

    public readonly string $reason;

    public function __construct(
        public readonly string $documentId,
        public readonly string $actorId,
        string $reason,
        public readonly ?string $terminalId = null,
    ) {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new RuntimeException('Le motif d\'anonymisation est obligatoire.');
        }
        if (mb_strlen($trimmed) > self::REASON_MAX_LENGTH) {
            throw new RuntimeException(sprintf(
                'Le motif d\'anonymisation dépasse %d caractères.',
                self::REASON_MAX_LENGTH,
            ));
        }
        $this->reason = $trimmed;
    }
}
