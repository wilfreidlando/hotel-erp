<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

/**
 * Input du ViewIdentityDocumentAction.
 *
 * `reason` est **obligatoire** (M39-11) — la consultation d'une pièce
 * d'identité est une action sensible journalisée. C'est `actorId` qui
 * est tracé, pas `reason`, mais `reason` est conservé dans la trace
 * pour auditabilité.
 */
final readonly class ViewIdentityDocumentInput
{
    public function __construct(
        public string $documentId,
        public string $versionId,
        public string $actorId,
        public string $reason,
        public RetrieveDocumentActionType $action = RetrieveDocumentActionType::VIEW,
        public ?string $terminalId = null,
    ) {}
}
