<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Support\BaseAction;

final class DeleteWorkflowAction extends BaseAction
{
    public function execute(WorkflowDefinition $workflow): void
    {
        $this->transaction(fn () => $workflow->delete());
    }
}
