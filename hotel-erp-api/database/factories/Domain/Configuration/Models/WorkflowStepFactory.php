<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowStep>
 */
class WorkflowStepFactory extends Factory
{
    protected $model = WorkflowStep::class;

    public function definition(): array
    {
        return [
            'workflow_definition_id' => WorkflowDefinition::factory(),
            'name' => fake()->randomElement([
                'Réception demande', 'Validation chef service',
                'Approbation directeur', 'Notification client',
            ]),
            'step_order' => 1,
            'step_type' => WorkflowStep::TYPE_APPROVAL,
            'approver_type' => fake()->randomElement([
                WorkflowStep::APPROVER_ROLE,
                WorkflowStep::APPROVER_USER,
                WorkflowStep::APPROVER_MANAGER,
            ]),
            'approver_id' => fake()->uuid(),
            'approver_department_id' => null,
            'step_config' => null,
            'conditions' => null,
            'timeout_hours' => fake()->randomElement([24, 48, 72, null]),
            'escalate_to' => null,
            'status' => WorkflowStep::STATUS_ACTIVE,
        ];
    }

    public function managerApproval(): static
    {
        return $this->state(fn () => [
            'name' => 'Approbation manager',
            'step_type' => WorkflowStep::TYPE_APPROVAL,
            'approver_type' => WorkflowStep::APPROVER_MANAGER,
        ]);
    }

    public function notification(): static
    {
        return $this->state(fn () => [
            'name' => 'Notification',
            'step_type' => WorkflowStep::TYPE_NOTIFICATION,
            'approver_type' => null,
            'approver_id' => null,
        ]);
    }
}
