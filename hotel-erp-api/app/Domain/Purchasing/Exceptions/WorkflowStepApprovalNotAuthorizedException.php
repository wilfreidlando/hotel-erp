<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Exceptions;

use RuntimeException;

/**
 * Chantier 30 — raised when a user attempts to approve a purchase
 * request/supplier invoice gated by an active workflow, but does not
 * hold the role required by the workflow's current step. Maps to
 * HTTP 403 with the stable code `WORKFLOW_STEP_APPROVAL_NOT_AUTHORIZED`.
 */
final class WorkflowStepApprovalNotAuthorizedException extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'Vous n\'êtes pas habilité à valider cette étape du circuit d\'approbation.');
    }
}
