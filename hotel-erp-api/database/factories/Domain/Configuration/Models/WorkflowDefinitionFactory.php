<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowDefinition>
 */
class WorkflowDefinitionFactory extends Factory
{
    protected $model = WorkflowDefinition::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement([
                'Approbation remboursement', 'Annulation réservation',
                'Ajustement tarifaire', 'Modification groupe',
            ]),
            'code' => strtoupper(fake()->unique()->lexify('WF?????')),
            'entity_type' => 'App\\Domain\\Reservation\\Models\\Reservation',
            'trigger_event' => fake()->randomElement(['created', 'status_changed', 'amount_exceeded', 'cancelled']),
            'description' => fake()->sentence(),
            'status' => WorkflowDefinition::STATUS_DRAFT,
            'conditions' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => WorkflowDefinition::STATUS_ACTIVE]);
    }

    public function refundApproval(): static
    {
        return $this->state(fn () => [
            'name' => 'Approbation remboursement',
            'code' => 'REFUND_APPROVAL',
            'trigger_event' => 'amount_exceeded',
            'conditions' => [['field' => 'amount', 'operator' => 'gt', 'value' => 1000]],
        ]);
    }
}
