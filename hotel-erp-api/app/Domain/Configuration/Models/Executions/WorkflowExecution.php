<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models\Executions;

use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Configuration\Models\WorkflowTransition;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sprint M3 — Workflow execution (Vol.1 §Module 6).
 *
 * One row per concrete execution of a WorkflowDefinition. Created when
 * the engine receives a trigger event that matches the workflow's
 * conditions. Moves through PENDING → RUNNING → COMPLETED | FAILED |
 * CANCELLED via {@see WorkflowStepLog} audit entries.
 *
 * ADR-0007: append-only per the audit pattern. UPDATE only on
 * status transitions (PENDING → RUNNING → COMPLETED|FAILED|CANCELLED);
 * once COMPLETED, the row is immutable.
 *
 * @property string $id
 * @property string $workflow_definition_id
 * @property string $establishment_id
 * @property string $source_entity_id
 * @property string $source_entity_type
 * @property string $trigger_event
 * @property string|null $current_step_id
 * @property string $status pending|running|completed|failed|cancelled
 * @property array<string,mixed>|null $context
 * @property array<string,mixed>|null $result
 */
class WorkflowExecution extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'workflow_executions';

    protected $fillable = [
        'workflow_definition_id',
        'establishment_id',
        'source_entity_id',
        'source_entity_type',
        'trigger_event',
        'current_step_id',
        'status',
        'context',
        'result',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'context' => 'array',
        'result' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function currentStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'current_step_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WorkflowStepLog::class)->orderBy('occurred_at');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
        ], true);
    }

    /**
     * Move the execution forward. Throws if already terminal.
     */
    public function transitionTo(string $newStatus, ?string $toStepId = null): void
    {
        if ($this->isTerminal()) {
            throw new \DomainException(
                "Cannot transition terminal execution {$this->id} (status={$this->status}) to {$newStatus}."
            );
        }
        $previous = $this->status;
        $this->status = $newStatus;
        if ($toStepId !== null) {
            $this->current_step_id = $toStepId;
        }
        if (in_array($newStatus, [self::STATUS_RUNNING], true) && $this->started_at === null) {
            $this->started_at = now();
        }
        if (in_array($newStatus, [self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED], true)) {
            $this->completed_at = now();
        }
        $this->save();

        WorkflowStepLog::create([
            'workflow_execution_id' => $this->id,
            'workflow_step_id' => $toStepId ?? $this->current_step_id,
            'establishment_id' => $this->establishment_id,
            'from_status' => $previous,
            'to_status' => $newStatus,
            'event' => 'transition',
            'occurred_at' => now(),
        ]);
    }
}
