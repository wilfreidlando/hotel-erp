<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Models\Document;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Consultation d'une pièce d'identité — variante sensible de
 * `RetrieveDocumentAction`.
 *
 * Comportements spécifiques :
 *  - **Motif obligatoire** : un `reason` vide ou trop court lève une
 *    exception. La traçabilité de la consultation sensible (M39-11)
 *    l'exige.
 *  - **Catégorie vérifiée** : seul `identity_document` (et par
 *    extension, toute catégorie avec `contains_pii = true`) passe par
 *    cette action. Consulter une facture par ce chemin lève
 *    `RuntimeException` — utiliser `RetrieveDocumentAction` directement.
 *  - **Journalisation** : la `document_access_logs` est tracée par
 *    `RetrieveDocumentAction` avec `reason` non nul.
 *
 * Le contrôle de permission (`establishment.document.view-sensitive`,
 * marqué `isSensitive = true`) est appliqué **en amont** par le
 * contrôleur HTTP ou l'appelant (cf. `PermissionMiddleware` /
 * ADR-0032). L'action elle-même ne re-vérifie pas.
 */
final class ViewIdentityDocumentAction extends BaseAction
{
    private const REASON_MIN_LENGTH = 3;

    private const REASON_MAX_LENGTH = 500;

    public function __construct(
        private readonly RetrieveDocumentAction $retrieve,
    ) {}

    public function execute(ViewIdentityDocumentInput $input): RetrieveDocumentResult
    {
        $reason = trim($input->reason);
        if (mb_strlen($reason) < self::REASON_MIN_LENGTH) {
            throw new RuntimeException(sprintf(
                'Motif de consultation trop court (min %d caractères).',
                self::REASON_MIN_LENGTH,
            ));
        }
        if (mb_strlen($reason) > self::REASON_MAX_LENGTH) {
            throw new RuntimeException(sprintf(
                'Motif de consultation trop long (max %d caractères).',
                self::REASON_MAX_LENGTH,
            ));
        }

        return $this->retrieve->execute(
            new RetrieveDocumentInput(
                documentId: $input->documentId,
                versionId: $input->versionId,
                actorId: $input->actorId,
                action: $input->action,
                reason: $reason,
                terminalId: $input->terminalId,
            ),
        );
    }
}
