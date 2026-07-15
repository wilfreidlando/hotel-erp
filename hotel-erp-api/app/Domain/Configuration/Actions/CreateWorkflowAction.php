<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateWorkflowInput;
use App\Domain\Configuration\Events\WorkflowCreated;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Support\BaseAction;

final class CreateWorkflowAction extends BaseAction
{
    public function execute(CreateWorkflowInput $input): WorkflowDefinition
    {
        return $this->transaction(function () use ($input) {
            $workflow = WorkflowDefinition::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'code' => $input->code,
                'entity_type' => $input->entity_type,
                'trigger_event' => $input->trigger_event,
                'description' => $input->description,
                'conditions' => $input->conditions,
                'settings' => $input->settings,
                'status' => WorkflowDefinition::STATUS_DRAFT,
            ]);

            $this->emit(new WorkflowCreated(
                workflow: $workflow,
                actorId: $input->actor_id,
            ));

            return $workflow;
        });
    }
}
