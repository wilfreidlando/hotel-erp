<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Actions\EvaluateWorkflowAction;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Establishment\Models\Establishment;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->establishment = Establishment::factory()->create();
});

describe('EvaluateWorkflowAction', function (): void {
    it('returns null when workflow is not active', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->create(['status' => WorkflowDefinition::STATUS_DRAFT]);

        $action = new EvaluateWorkflowAction();
        $step = $action->execute($workflow, ['amount' => 5000]);

        expect($step)->toBeNull();
    });

    it('returns first step when conditions are met', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->active()
            ->create();

        $step = WorkflowStep::factory()
            ->for($workflow)
            ->create([
                'step_order' => 1,
                'name' => 'Manager approval',
                'step_type' => WorkflowStep::TYPE_APPROVAL,
            ]);

        $action = new EvaluateWorkflowAction();
        $result = $action->execute($workflow, ['amount' => 5000]);

        expect($result)->toBeInstanceOf(WorkflowStep::class)
            ->and($result->id)->toBe($step->id)
            ->and($result->name)->toBe('Manager approval');
    });

    it('returns null when step conditions are not met', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->active()
            ->refundApproval()
            ->create();

        WorkflowStep::factory()
            ->for($workflow)
            ->create(['step_order' => 1]);

        $action = new EvaluateWorkflowAction();

        // Amount below threshold
        $result = $action->execute($workflow, ['amount' => 500]);

        expect($result)->toBeNull();
    });

    it('evaluates gt operator correctly', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->active()
            ->create([
                'conditions' => [['field' => 'amount', 'operator' => 'gt', 'value' => 1000]],
            ]);

        WorkflowStep::factory()->for($workflow)->create(['step_order' => 1]);

        $action = new EvaluateWorkflowAction();

        expect($action->execute($workflow, ['amount' => 1500]))->not()->toBeNull();
        expect($action->execute($workflow, ['amount' => 500]))->toBeNull();
    });

    it('evaluates in operator correctly', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->active()
            ->create([
                'conditions' => [['field' => 'type', 'operator' => 'in', 'value' => ['refund', 'adjustment']]],
            ]);

        WorkflowStep::factory()->for($workflow)->create(['step_order' => 1]);

        $action = new EvaluateWorkflowAction();

        expect($action->execute($workflow, ['type' => 'refund']))->not()->toBeNull();
        expect($action->execute($workflow, ['type' => 'cancellation']))->toBeNull();
    });
});
