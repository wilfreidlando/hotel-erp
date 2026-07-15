<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateWorkflowInput;
use App\Domain\Configuration\Events\WorkflowCreated;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Support\BaseAction;

final class UpdateWorkflowAction extends BaseAction
{
    public function execute(WorkflowDefinition $workflow, UpdateWorkflowInput $input): WorkflowDefinition
    {
        return $this->transaction(function () use ($workflow, $input) {
            $data = array_filter([
                'name' => $input->name ?? $input->name_,
                'description' => $input->description,
                'status' => $input->status,
                'conditions' => $input->conditions,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $workflow->update($data);
            $workflow->refresh();

            $this->emit(new WorkflowCreated(
                workflow: $workflow,
                actorId: $input->actor_id,
            ));

            return $workflow;
        });
    }
}
